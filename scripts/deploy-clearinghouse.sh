#!/usr/bin/env bash

# Clearinghouse Integration Deployment Script
# Provides safe, repeatable deployment with rollback capabilities

set -euo pipefail

# Configuration
APP_NAME="medicine-ai"
APP_DIR="/var/www/${APP_NAME}"
DEPLOY_ENV="${1:-production}"
BACKUP_ROOT="/var/backups/${APP_NAME}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
BACKUP_DIR="${BACKUP_ROOT}/${TIMESTAMP}"
ROLLBACK_SCRIPT="${BACKUP_DIR}/rollback.sh"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-php8.2-fpm}"

case "${DEPLOY_ENV}" in
    production|staging) ;;
    *)
        echo "[ERROR] Invalid DEPLOY_ENV '${DEPLOY_ENV}'. Allowed: production, staging" >&2
        exit 1
        ;;
esac

# Color codes for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

log_info() { echo -e "${BLUE}[INFO]${NC} $1"; }
log_success() { echo -e "${GREEN}[SUCCESS]${NC} $1"; }
log_warning() { echo -e "${YELLOW}[WARNING]${NC} $1"; }
log_error() { echo -e "${RED}[ERROR]${NC} $1" >&2; }

# Safely read a single key from .env without executing shell content
read_env_var() {
    local file="$1"
    local key="$2"
    if [[ ! -f "$file" ]]; then
        return 0
    fi
    local raw
    raw="$(grep -m1 -E "^${key}=" "$file" 2>/dev/null | cut -d= -f2- || true)"
    # Strip surrounding single/double quotes and trailing CR
    raw="${raw%$'\r'}"
    raw="${raw%\"}"
    raw="${raw#\"}"
    raw="${raw%\'}"
    raw="${raw#\'}"
    printf '%s' "$raw"
}

# Pre-deployment checks
pre_deployment_checks() {
    log_info "Running pre-deployment checks..."

    if [[ ! -d "${APP_DIR}" ]]; then
        log_error "Application directory not found: ${APP_DIR}"
        exit 1
    fi

    cd "${APP_DIR}"

    if ! php artisan migrate:status >/dev/null 2>&1; then
        log_error "Database connectivity check failed"
        exit 1
    fi

    DISK_USAGE="$(df "${APP_DIR}" | awk 'NR==2 {gsub("%", "", $5); print $5}')"
    if [[ -n "${DISK_USAGE}" && "${DISK_USAGE}" -gt 90 ]]; then
        log_error "Disk usage is too high: ${DISK_USAGE}%"
        exit 1
    fi

    log_success "Pre-deployment checks passed"
}

# Create backup (database password passed via MYSQL_PWD, never CLI args)
create_backup() {
    log_info "Creating backup..."

    mkdir -p "${BACKUP_DIR}"
    chmod 700 "${BACKUP_DIR}"

    if [[ -f "${APP_DIR}/.env" ]]; then
        cp "${APP_DIR}/.env" "${BACKUP_DIR}/.env.backup"
        chmod 600 "${BACKUP_DIR}/.env.backup"
    fi

    # Backup application code (exclude vendor/node_modules for speed)
    tar -C /var/www -czf "${BACKUP_DIR}/app_backup.tar.gz" \
        --exclude="${APP_NAME}/vendor" \
        --exclude="${APP_NAME}/node_modules" \
        "${APP_NAME}"

    # Backup database using MYSQL_PWD
    local db_name db_user db_pass
    db_name="$(read_env_var "${APP_DIR}/.env" DB_DATABASE)"
    db_user="$(read_env_var "${APP_DIR}/.env" DB_USERNAME)"
    db_pass="$(read_env_var "${APP_DIR}/.env" DB_PASSWORD)"

    if [[ -z "${db_name}" || -z "${db_user}" ]]; then
        log_error "Could not read DB_DATABASE/DB_USERNAME from .env"
        exit 1
    fi

    chmod 700 "${BACKUP_DIR}"
    MYSQL_PWD="${db_pass}" mysqldump --single-transaction --routines --triggers \
        -h "$(read_env_var "${APP_DIR}/.env" DB_HOST)" \
        -u "${db_user}" "${db_name}" > "${BACKUP_DIR}/database_backup.sql"
    chmod 600 "${BACKUP_DIR}/database_backup.sql"

    # Create rollback script (quoted heredoc: no secrets embedded)
    cat > "${ROLLBACK_SCRIPT}" <<'EOF'
#!/usr/bin/env bash
set -euo pipefail

APP_DIR="__APP_DIR__"
BACKUP_DIR="__BACKUP_DIR__"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-php8.2-fpm}"

read_env_var() {
    local file="$1" key="$2"
    [[ -f "$file" ]] || return 0
    local raw
    raw="$(grep -m1 -E "^${key}=" "$file" 2>/dev/null | cut -d= -f2- || true)"
    raw="${raw%$'\r'}"
    raw="${raw%\"}"; raw="${raw#\"}"; raw="${raw%\'}"; raw="${raw#\'}"
    printf '%s' "$raw"
}

echo "Rolling back deployment in ${APP_DIR}..."

if [[ -f "${BACKUP_DIR}/.env.backup" ]]; then
    cp "${BACKUP_DIR}/.env.backup" "${APP_DIR}/.env"
    chmod 640 "${APP_DIR}/.env"
fi

if [[ -f "${BACKUP_DIR}/app_backup.tar.gz" ]]; then
    rm -rf "${APP_DIR}/app" "${APP_DIR}/bootstrap/app.php" "${APP_DIR}/config" "${APP_DIR}/database" "${APP_DIR}/public/build" "${APP_DIR}/resources" "${APP_DIR}/routes"
    tar -C /var/www -xzf "${BACKUP_DIR}/app_backup.tar.gz"
fi

db_name="$(read_env_var "${APP_DIR}/.env" DB_DATABASE)"
db_user="$(read_env_var "${APP_DIR}/.env" DB_USERNAME)"
db_pass="$(read_env_var "${APP_DIR}/.env" DB_PASSWORD)"
db_host="$(read_env_var "${APP_DIR}/.env" DB_HOST)"
if [[ -n "${db_name}" && -n "${db_user}" && -f "${BACKUP_DIR}/database_backup.sql" ]]; then
    MYSQL_PWD="${db_pass}" mysql -h "${db_host}" -u "${db_user}" "${db_name}" < "${BACKUP_DIR}/database_backup.sql"
fi

systemctl reload "${PHP_FPM_SERVICE}" 2>/dev/null || true
echo "Rollback completed"
EOF

    sed -i "s|__APP_DIR__|${APP_DIR}|g; s|__BACKUP_DIR__|${BACKUP_DIR}|g" "${ROLLBACK_SCRIPT}"
    chmod 700 "${ROLLBACK_SCRIPT}"

    log_success "Backup created at ${BACKUP_DIR}"
}

# Deploy application
deploy_application() {
    log_info "Deploying application..."

    cd "${APP_DIR}"

    git fetch origin
    git checkout "${DEPLOY_ENV}"
    git pull origin "${DEPLOY_ENV}"

    composer install --no-dev --optimize-autoloader --no-interaction

    if [[ -f package.json && -f package-lock.json ]]; then
        npm ci --no-fund --no-audit
        npm run build
    fi

    php artisan migrate --force

    php artisan optimize:clear
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache

    log_success "Application deployed successfully"
}

# Run health checks
run_health_checks() {
    log_info "Running health checks..."

    sleep 3

    if ! curl -fsS http://localhost/health >/dev/null; then
        log_error "Health check failed - application not responding"
        return 1
    fi

    if ! php artisan migrate:status >/dev/null 2>&1; then
        log_error "Database health check failed"
        return 1
    fi

    if ! pgrep -f "php.*artisan.*queue:work" >/dev/null; then
        log_warning "Queue worker not running"
    fi

    log_success "All health checks passed"
    return 0
}

# Graceful PHP-FPM reload (zero downtime)
zero_downtime_deploy() {
    log_info "Performing zero-downtime PHP-FPM reload..."

    if systemctl is-active --quiet "${PHP_FPM_SERVICE}"; then
        systemctl reload "${PHP_FPM_SERVICE}"
    else
        log_warning "${PHP_FPM_SERVICE} is not managed by systemd; skipping reload"
    fi

    log_success "Zero-downtime reload completed"
}

# Post-deployment tasks
post_deployment_tasks() {
    log_info "Running post-deployment tasks..."

    chown -R www-data:www-data "${APP_DIR}"
    find "${APP_DIR}" -type d -exec chmod 755 {} +
    find "${APP_DIR}" -type f -exec chmod 644 {} +
    find "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache" -type d -exec chmod 775 {} +
    find "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache" -type f -exec chmod 664 {} +
    if [[ -f "${APP_DIR}/.env" ]]; then
        chmod 640 "${APP_DIR}/.env"
    fi

    log_success "Post-deployment tasks completed"
}

# Rollback function
rollback() {
    log_error "Deployment failed, initiating rollback..."

    if [[ -f "${ROLLBACK_SCRIPT}" ]]; then
        bash "${ROLLBACK_SCRIPT}"
        log_info "Rollback completed"
        exit 1
    else
        log_error "No rollback script found at ${ROLLBACK_SCRIPT}"
        exit 1
    fi
}

main() {
    log_info "Starting deployment of ${APP_NAME} to ${DEPLOY_ENV} environment"
    log_info "Timestamp: ${TIMESTAMP}"

    pre_deployment_checks
    create_backup

    if ! deploy_application; then
        rollback
    fi

    if ! run_health_checks; then
        rollback
    fi

    if ! zero_downtime_deploy; then
        rollback
    fi

    post_deployment_tasks || log_warning "Post-deployment tasks failed, but deployment succeeded"

    log_success "Deployment completed successfully!"
    log_info "Rollback script available at: ${ROLLBACK_SCRIPT}"

    # Clean up old backups (keep last 10)
    find "${BACKUP_ROOT}" -maxdepth 1 -type d -name "20*" | sort | head -n -10 | xargs -r rm -rf
}

case "${1:-}" in
    --rollback)
        if [[ -z "${2:-}" ]]; then
            log_error "Please specify timestamp for rollback: $0 --rollback YYYYMMDD_HHMMSS"
            exit 1
        fi
        ROLLBACK_TARGET="/var/backups/${APP_NAME}/${2}/rollback.sh"
        if [[ -f "${ROLLBACK_TARGET}" ]]; then
            bash "${ROLLBACK_TARGET}"
        else
            log_error "Rollback script not found: ${ROLLBACK_TARGET}"
            exit 1
        fi
        ;;
    --list-backups)
        log_info "Available backups:"
        ls -1 "${BACKUP_ROOT}/" 2>/dev/null | grep '^20' || true
        ;;
    *)
        main
        ;;
esac
