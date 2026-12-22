# Tests

These run the plugin over HTTP in a throwaway WordPress and check the description it takes
from a page's own words when the page has shortcodes in it.

With the WordPress Playground command-line tool (`@wp-playground/cli`), from a clone of this
repository:

```bash
npx @wp-playground/cli server --port 9400 \
  --mount "$PWD:/wordpress/wp-content/plugins/maxsys-simple-meta-tags" \
  --mount "$PWD/tests/mu-plugins:/wordpress/wp-content/mu-plugins" \
  --blueprint tests/blueprint.json
```

Then, in a second terminal:

```bash
bash tests/run.sh http://127.0.0.1:9400
```

The plugin in `tests/mu-plugins` opens a route that needs no sign-in, so use it only in a
throwaway site.
