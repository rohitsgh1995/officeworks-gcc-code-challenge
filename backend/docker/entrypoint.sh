#!/bin/sh
set -e

# Nothing is encrypted at rest yet, so a throwaway key per container is fine for local
# runs and keeps secrets out of the repo. Real environments inject APP_KEY from a secret
# store (e.g. AWS Secrets Manager via the ECS task definition).
if [ -z "$APP_KEY" ]; then
    APP_KEY="base64:$(head -c 32 /dev/urandom | base64 | tr -d '\n')"
    export APP_KEY
fi

exec "$@"
