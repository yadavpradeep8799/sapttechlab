# SaptTech Labs website

- `*.html`, `css`, `js`, `fonts`, `images`: the static version of the site
- `wordpress/sapttech`: WordPress theme with the same design
- `wordpress/sapttech-core`: plugin for case studies, contact leads, site details and redirects
- `wordpress/sapttech-import`: one-time plugin that adds the pages, case studies, articles and menus
- `wordpress/deploy.sh`: installs or updates the WordPress site on an Ubuntu server
- `deploy/`: hosts only the static version. Not needed for WordPress

## Update the WordPress site

    bash wordpress/deploy.sh ubuntu@SERVER_IP

Later runs update only the theme and the core plugin. Content and leads stay as they are.
Never commit passwords, `wp-config.php` or database dumps.
