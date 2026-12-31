set -eu

cd "$(dirname "$0")/../.."

reports="include/diagnostics/reports"
mkdir -p "$reports"

tmp="$(mktemp -d "$reports/.run.XXXXXX")"
trap 'rm -rf "$tmp"' EXIT

status=0

php public/app/modules/composer/vendor/bin/phpunit \
    --log-junit "$tmp/junit.xml" >/dev/null 2>&1 || status=$?

php include/diagnostics/phpunit/export_report.php \
    "$tmp/junit.xml" "$status" > "$tmp/latest.json"

mv "$tmp/latest.json" "$reports/latest.json"

exit "$status"