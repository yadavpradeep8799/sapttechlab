# SaptTech Labs website

- `*.html`, `css`, `js`, `fonts`, `images`: the static version of the site
- `wordpress/sapttech`: WordPress theme with the same design
- `wordpress/sapttech-core`: plugin for case studies, contact leads, site details and redirects
- `wordpress/sapttech-import`: one-time plugin that adds the pages, case studies, articles and menus
- `wordpress/deploy.sh`: installs or updates the WordPress site on an Ubuntu server
- `deploy/`: hosts only the static version. Not needed for WordPress

## Install on a server

On a new Ubuntu or Debian server:

    git clone https://github.com/yadavpradeep8799/sapttechlab.git
    cd sapttechlab
    sudo bash wordpress/server.sh dev.sapttechlabs.com

Once DNS points to the server, add HTTPS:

    sudo bash wordpress/server.sh dev.sapttechlabs.com https

## Update

    git pull
    sudo bash wordpress/server.sh dev.sapttechlabs.com https

To also bring the pages and case studies to the texts in this repository (the database is saved in `/root` first, and pages changed in WordPress are skipped):

    sudo bash wordpress/server.sh dev.sapttechlabs.com content

Other updates change only the theme and the core plugin. Content and leads stay as they are.
Never commit passwords, `wp-config.php` or database dumps.
