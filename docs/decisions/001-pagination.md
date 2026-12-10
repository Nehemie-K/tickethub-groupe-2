# Décision 001 : stratégie de pagination

Statut : acceptée

## Contexte

L'API TicketHub expose des listes paginées. Deux stratégies existent dans Laravel :

- `paginate()` (offset) : `LIMIT 15 OFFSET n` plus un `COUNT(*)` pour le total et les numéros de page.
- `cursorPaginate()` (cursor) : reprend après le dernier élément vu (`WHERE id > ?`), sans `OFFSET` ni `COUNT(*)`.

Il fallait savoir laquelle utiliser pour le catalogue public et laquelle pour un export de billets.

## Méthode de mesure

- Base en mode `full` : 513 883 billets dans la table `tickets`.
- 15 éléments par page, tri sur `id` (clé primaire indexée).
- Pour chaque mesure : 1 passe de chauffe non comptée, puis 5 passages, on garde la médiane.
- Pour le cursor à la « page 20 000 » : on calcule d'abord l'id du dernier billet de la page 19 999 (non compté, car un vrai client reçoit son curseur dans la réponse précédente), puis on demande la page suivante.
- Environnement : Docker Desktop sous Windows, MySQL 8.4. Le script de mesure était temporaire et n'est pas conservé dans le dépôt.
- Deux séries lancées, pour vérifier la stabilité.

## Mesures (médianes, en ms)

| Stratégie | Page | Série 1 | Série 2 |
|---|---|---|---|
| `paginate()` | 1 | 292,53 | 131,46 |
| `paginate()` | 20 000 | 369,75 | 405,20 |
| `cursorPaginate()` | 1 | 2,34 | 1,46 |
| `cursorPaginate()` | 20 000 | 1,90 | 2,29 |

Lecture des résultats :

- L'offset ralentit avec la profondeur : dans la série 2, la page 20 000 est environ 3 fois plus lente que la page 1, parce que MySQL lit puis ignore toutes les lignes précédentes. La série 1 est plus bruitée (écart plus faible).
- L'offset est lent même à la page 1 : le `COUNT(*)` sur plus de 500 000 lignes est exécuté à chaque requête.
- Le cursor reste à 1,5 à 2,3 ms, que l'on soit au début ou à la page 20 000, car il s'appuie sur l'index de la clé primaire. À la page 20 000 il est environ 180 à 200 fois plus rapide que l'offset.

## Décision

### Catalogue public des événements : offset (`paginate()`)

- Le catalogue ne liste que les événements publiés et à venir. Il est bien plus petit que la table des billets, et on n'y navigue pas jusqu'à des milliers de pages.
- Les applications mobile et web ont besoin des numéros de page, du total et de la possibilité d'aller directement à une page : c'est ce que donne l'offset (clés `links` et `meta`).
- La taille de page est bornée à 100 (`per_page`), ce qui limite le coût d'une requête.
- Limite : nous n'avons pas mesuré la table `events`, ce choix repose sur son volume attendu, pas sur une mesure. À revalider si le catalogue grossit fortement.

### Export de billets : cursor (`cursorPaginate()`)

- L'export parcourt la table `tickets` (plus de 500 000 lignes) du début à la fin : un parcours séquentiel n'a pas besoin de sauter à une page précise.
- Le temps par page reste constant (environ 2 ms) du début à la fin. Avec l'offset, chaque page serait de plus en plus lente et l'export deviendrait très long.
- Le cursor évite aussi le `COUNT(*)` répété sur toute la table.
- Il est stable si des billets sont créés pendant l'export : avec l'offset, des lignes peuvent être sautées ou lues deux fois.

## Conséquences et limites

- Le cursor impose un tri déterministe sur une colonne indexée et unique (ici `id`). Pour un tri sur une colonne non unique (par exemple `starts_at`), il faut ajouter `id` en critère de départage.
- Le cursor ne permet pas de sauter à la page 20 000 ni d'afficher un total : mauvais choix pour une interface avec pagination numérotée.
- Les mesures dépendent de la machine : l'écart entre les stratégies est fiable, les valeurs absolues le sont moins.
