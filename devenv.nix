{ pkgs, lib, config, inputs, ... }:

{
  scripts.a.exec = "php artisan $@";
  scripts.aa.exec = "docker compose exec web php artisan $@";
  scripts.atf.exec = "aa test --filter $@";

  processes = {
    containers.exec = "docker compose up";
    queues.exec = "sleep 5s && aa queue:listen --tries=1";
    frontend.exec = "pnpm dev";
  };

  # Snapshot prep for the Zweigwerk factory; runs once per snapshot build.
  tasks."factory:setup".exec = ''
    set -euo pipefail
    cd "$DEVENV_ROOT"

    docker compose build
    docker compose pull --ignore-buildable
    docker builder prune -f

    composer install --no-interaction
    pnpm install --frozen-lockfile
    pnpm build

    if [ ! -f .env ]; then
      cp .env.example .env
      php artisan key:generate --ansi
    fi

    # Previews need one address: built assets served by the app, and APP_URL set per workspace.
    if [ ! -f devenv.local.nix ]; then
      cat > devenv.local.nix <<'EOF'
    { lib, ... }: {
      processes.frontend.exec = lib.mkForce "pnpm build --watch";
      processes.containers.exec = lib.mkForce "APP_URL=$(zweig-preview-url 8000) docker compose up";
    }
    EOF
    fi
    if [ ! -f docker-compose.override.yml ]; then
      cat > docker-compose.override.yml <<'EOF'
    services:
      web:
        environment:
          - APP_URL
    EOF
    fi

    docker compose up -d db
    trap 'docker compose down' EXIT
    until docker compose exec -T db mariadb -h127.0.0.1 -ulife -plife -e 'select 1' life >/dev/null 2>&1; do sleep 1; done
    docker compose run --rm --no-deps -T web php artisan migrate --force
  '';

  dotenv.disableHint = true;

  packages = with pkgs; [
    git-cliff
    actionlint
  ];

  languages = {
    php = {
      enable = true;
      package = pkgs.php83.buildEnv {
        extensions = { all, enabled }: with all; enabled ++ [
          bz2
          curl
          dom
          filter
          fileinfo
          gd
          iconv
          imagick
          intl
          mbstring
          openssl
          pdo
          pdo_mysql
          pdo_sqlite
          session
          sodium
          sqlite3
          tidy
          tokenizer
          xdebug
          xmlwriter
          zip
          zlib
        ];
        extraConfig = ''
          xdebug.mode=debug
          xdebug.discover_client_host
        '';
      };
    };

    javascript = {
      enable = true;
      pnpm.enable = true;
    };
  };
}
