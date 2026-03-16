# space rock naming

a php web app that shows asteroids currently close to earth (from the nasa neows api) and lets users dedicate one to a special person via a shareable link.

## files

| file          | purpose                                      |
|---------------|----------------------------------------------|
| index.php     | homepage, fetches and displays asteroid list  |
| dedicate.php  | single asteroid view and dedication form      |
| view.php      | shareable dedication page (link-based, no db) |
| style.css     | all styles                                    |
| stars.js      | animated star field background                |

## how shareable links work

no database is needed. the dedication data (name + message) is encoded in the url as query parameters. anyone with the link can see the dedication page. the url looks like:

```
view.php?id=2154652&to=grandma+ruth&msg=you+always+said+i+was+out+of+this+world
```
