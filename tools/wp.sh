#!/bin/bash
# Run WP-CLI against the local Docker WordPress: tools/wp.sh plugin list
cd "$(dirname "$0")/../env" && exec docker compose run --rm -T cli "$@"
