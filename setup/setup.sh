#!/usr/bin/env bash

RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[1;34m'
NC='\033[0m'

if [ -z "$1" ]; then
    echo -e "Usage: setup.sh <parameters>"
else
    case "$1" in
        --install | -i)
            echo -e "   "
            echo -e "   ${YELLOW}+=============================================================+"
            echo -e "   |                                                             |"
            echo -e "   |              ${BLUE}You are about to run an .sh script${YELLOW}             |"
            echo -e "   |                  ${BLUE}in your host's environment${YELLOW}                 |"
            echo -e "   |                                                             |"
            echo -e "   +=============================================================+"
            echo -e "   "
            echo -e "   ${YELLOW}+=============================================================+"
            echo -e "   |                                                             |"
            echo -e "   | ${BLUE}This includes:${YELLOW}                                              |"
            echo -e "   ${YELLOW}| ├──${BLUE} Generating a custom .env file in downloaded repo${YELLOW}        |"
            echo -e "   ${YELLOW}| ├──${BLUE} Downloading github repository with portal template:${YELLOW}     |"
            echo -e "   ${YELLOW}| |${BLUE}   https://github.com/jstpp/ESITDefaultTemplate.git${YELLOW}        |"
            echo -e "   ${YELLOW}| ├──${BLUE} Adjusting file permissions to the content of this${YELLOW}       |"
            echo -e "   ${YELLOW}| |${BLUE}   repo${YELLOW}                                                    |"
            echo -e "   ${YELLOW}| ├──${BLUE} Creating directories for stuff like storage etc.${YELLOW}        |"
            echo -e "   ${YELLOW}| ├──${BLUE} Running docker compose build (--force-recreate --build)${YELLOW} |"
            echo -e "   |                                                             |"
            echo -e "   +=============================================================+"
            echo -e "   "
            echo -e "   ${BLUE}If you don't feel comfortable with it, or you don't"
            echo -e "   have ${YELLOW}openssl installed${BLUE} feel free to set the app up manually.${NC}"
            echo -e "   "
            sleep 5

            SCRIPT_DIR=$( cd -- "$( dirname -- "${BASH_SOURCE[0]}" )" &> /dev/null && pwd )

            if [ ! -f "$SCRIPT_DIR/../.env" ]; then
                "$SCRIPT_DIR/generate_env.sh" "$SCRIPT_DIR"
            else
                echo ".env already exists. Keeping existing credentials."
            fi

            # Download default portal template
            rm -Rf "$SCRIPT_DIR/../public/portal"
            rm -Rf "$SCRIPT_DIR/../include/portal"
            git clone https://github.com/jstpp/ESITDefaultTemplate.git "$SCRIPT_DIR/../public/portal" && cd "$SCRIPT_DIR/../public/portal" && git checkout 325c48b && cd "$SCRIPT_DIR/../"
            cp -r "$SCRIPT_DIR/../public/portal/img/"* "$SCRIPT_DIR/../public/img/"

            find "$SCRIPT_DIR/../setup"   -type d -exec chmod 0755 {} +
            find "$SCRIPT_DIR/../setup"   -type f -exec chmod 0744 {} +

            find "$SCRIPT_DIR/../include" -type d -exec chmod 0755 {} +
            find "$SCRIPT_DIR/../include" -type f -exec chmod 0644 {} +

            find "$SCRIPT_DIR/../public"  -type d -exec chmod 0755 {} +
            find "$SCRIPT_DIR/../public"  -type f -exec chmod 0644 {} +

            find "$SCRIPT_DIR/../locale"  -type d -exec chmod 0755 {} +
            find "$SCRIPT_DIR/../locale"  -type f -exec chmod 0644 {} +

            find "$SCRIPT_DIR/../worker"  -type d -exec chmod 0755 {} +
            find "$SCRIPT_DIR/../worker"  -type f -exec chmod 0644 {} +

            find "$SCRIPT_DIR/../public/portal"  -type d -exec chmod 0755 {} +
            find "$SCRIPT_DIR/../public/portal"  -type f -exec chmod 0644 {} +

            # Initialize storage for a fresh installation.
            storage="$SCRIPT_DIR/../storage"
            (umask 027; mkdir -p "$storage"/content/{alg,ctf-public,ctf-private,submissions,video,img/header} \
                "$storage"/articles/img/{header,content} "$storage"/portal/{page_blocks,resources} "$storage"/logs/worker) || return 1
            cp -n "$SCRIPT_DIR/../public/portal/elements/"*.html "$storage/portal/page_blocks/" || return 1
            chmod 2770 "$storage/logs/worker"
            mkdir -p "$SCRIPT_DIR/../public/include/js" "$SCRIPT_DIR/../public/img/plugins" \
                "$SCRIPT_DIR/../include/plugins" "$SCRIPT_DIR/../public/img/articles/"{header,content} \
                "$SCRIPT_DIR/../public/img/problemsets/header"
            chmod -R 0750 "$SCRIPT_DIR/../public/img"
            chmod -R 0755 "$SCRIPT_DIR/../public/include/js"
            chmod -R 0775 "$SCRIPT_DIR/../include/plugins"

            # Run docker
            H_UID=$(id -u) H_GID=$(id -g) docker compose -f "$SCRIPT_DIR/../compose.yaml" up --force-recreate --build
            return
            ;;

        --purge | -p)
            echo -e "   "
            echo -e "   ${YELLOW}+=============================================================+"
            echo -e "   |                                                             |"
            echo -e "   |              ${BLUE}You are about to run an .sh script${YELLOW}             |"
            echo -e "   |                  ${BLUE}in your host's environment${YELLOW}                 |"
            echo -e "   |                                                             |"
            echo -e "   +=============================================================+"
            echo -e "   "
            echo -e "   ${YELLOW}+=============================================================+"
            echo -e "   |                                                             |"
            echo -e "   | ${BLUE}This includes:${YELLOW}                                              |"
            echo -e "   ${YELLOW}| ├──${BLUE} Removing files from specified directories${YELLOW}               |"
            echo -e "   |                                                             |"
            echo -e "   +=============================================================+"
            echo -e "   "
            echo -e "   ${BLUE}If you don't feel comfortable with it, feel free to set"
            echo -e "   the app up manually.${NC}"
            echo -e "   "
            sleep 5

            SCRIPT_DIR=$( cd -- "$( dirname -- "${BASH_SOURCE[0]}" )" &> /dev/null && pwd )

            rm -r "$SCRIPT_DIR/../worker/solutions/"*
            rm -r "$SCRIPT_DIR/../worker/inout/"*
            rm -r "$SCRIPT_DIR/../storage/articles/img/"*
            rm -r "$SCRIPT_DIR/../storage/content/alg/"*
            rm -r "$SCRIPT_DIR/../storage/content/ctf-private/"*
            rm -r "$SCRIPT_DIR/../storage/content/ctf-public/"*
            rm -r "$SCRIPT_DIR/../storage/content/img/"*
            rm -r "$SCRIPT_DIR/../storage/content/submissions/"*
            rm -r "$SCRIPT_DIR/../storage/content/video/"*
            rm -r "$SCRIPT_DIR/../storage/diagnostics/"*
            rm -r "$SCRIPT_DIR/../storage/logs/worker/"*
            rm -r "$SCRIPT_DIR/../storage/portal/example_content/"*
            rm -r "$SCRIPT_DIR/../storage/portal/resources/"*

            return
            ;;

        --regenerate-env | -e)
            echo -e "   "
            echo -e "   ${YELLOW}+=============================================================+"
            echo -e "   |                                                             |"
            echo -e "   |              ${BLUE}You are about to run an .sh script${YELLOW}             |"
            echo -e "   |                  ${BLUE}in your host's environment${YELLOW}                 |"
            echo -e "   |                                                             |"
            echo -e "   +=============================================================+"
            echo -e "   "
            echo -e "   ${YELLOW}+=============================================================+"
            echo -e "   |                                                             |"
            echo -e "   | ${BLUE}This includes:${YELLOW}                                              |"
            echo -e "   ${YELLOW}| ├──${BLUE} Generating new .env file                         ${YELLOW}       |"
            echo -e "   |                                                             |"
            echo -e "   +=============================================================+"
            echo -e "   "
            echo -e "   ${BLUE}If you don't feel comfortable with it, feel free to set"
            echo -e "   the app up manually.${NC}"
            echo -e "   "
            sleep 5

            SCRIPT_DIR=$( cd -- "$( dirname -- "${BASH_SOURCE[0]}" )" &> /dev/null && pwd )
            "$SCRIPT_DIR/generate_env.sh" "$SCRIPT_DIR"

            return
            ;;
    esac
fi