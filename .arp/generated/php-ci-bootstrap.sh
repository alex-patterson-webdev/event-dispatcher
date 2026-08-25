#!/usr/bin/env sh

set -eu

ARP_PHP_EXTENSION_CACHE_DIR=${ARP_PHP_EXTENSION_CACHE_DIR:-.cache/arp/php-extensions}
ARP_PHP_PLATFORM_DIR=${ARP_PHP_PLATFORM_DIR:-.arp/platform}
arp_action=${1:-prepare}
arp_expected_composer_lock_sha256='e527b354ecbd307705321f0796c27cb9a31a8a3bbe8b4ccfeed8e0485fc8aad6'
arp_build_dependencies_installed=0
arp_temp_dir=

arp_log()
{
    printf 'arp-php-ci-bootstrap: %s\n' "$1"
}

arp_fail()
{
    arp_log "$1" >&2
    exit 1
}

arp_cleanup()
{
    arp_exit_code=$?
    trap - 0 1 2 15

    if [ -n "${arp_temp_dir}" ] && [ -d "${arp_temp_dir}" ]; then
        rm -rf "${arp_temp_dir}"
    fi

    if [ "${arp_build_dependencies_installed}" -eq 1 ]; then
        apk del .arp-php-ci-build-deps >/dev/null 2>&1 || true
    fi

    exit "${arp_exit_code}"
}

trap arp_cleanup 0 1 2 15

arp_require_command()
{
    command -v "$1" >/dev/null 2>&1 || arp_fail "Required command is unavailable: $1"
}

arp_extension_loaded()
{
    php -r 'exit(extension_loaded($argv[1]) ? 0 : 1);' "$1"
}

arp_extension_exact()
{
    php -r 'exit(extension_loaded($argv[1]) && phpversion($argv[1]) === $argv[2] ? 0 : 1);' "$1" "$2"
}

arp_enable_extension()
{
    printf 'extension=%s.so\n' "$1" > "$(php-config --ini-dir)/50-arp-$1.ini"
}

arp_assert_loaded()
{
    for arp_extension_name in "$@"; do
        arp_extension_loaded "${arp_extension_name}" \
            || arp_fail "Required PHP extension is not loaded: ${arp_extension_name}"
    done
}

arp_report_extension_mismatch()
{
    arp_actual_extension_version=$(php -r 'echo phpversion($argv[1]) ?: "unknown";' "$2")
    arp_fail \
        "$1 version mismatch: expected $3; found ${arp_actual_extension_version}; use a compatible provision"
}

arp_assert_extension_exact()
{
    if ! arp_extension_loaded "$2"; then
        arp_fail "$1 did not load after platform preparation"
    fi

    if ! arp_extension_exact "$2" "$3"; then
        arp_report_extension_mismatch "$1" "$2" "$3"
    fi
}

arp_install_build_dependencies()
{
    if [ "${arp_build_dependencies_installed}" -eq 0 ]; then
        arp_log 'installing temporary PHP build dependencies'
        apk add --no-cache --virtual .arp-php-ci-build-deps ${PHPIZE_DEPS} linux-headers
        arp_build_dependencies_installed=1
    fi
}

case "${arp_action}" in
    prepare|verify) ;;
    *) arp_fail "Unsupported action: ${arp_action}; expected prepare or verify" ;;
esac

for arp_required_command in composer php sha256sum uname
do
    arp_require_command "${arp_required_command}"
done

arp_log 'verifying the selected PHP and Composer runtime'
arp_expected_php='8.4.11'
arp_expected_php_api='20240924'
arp_expected_thread_safety='nts'
arp_expected_composer='2.8.10'

arp_actual_php=$(php -r 'echo PHP_VERSION;')
[ "${arp_actual_php}" = "${arp_expected_php}" ] \
    || arp_fail "PHP version mismatch: expected ${arp_expected_php}; found ${arp_actual_php}"

arp_actual_php_api=$(php -r '
$extensionDirectory = ini_get("extension_dir");
if (
    !is_string($extensionDirectory)
    || preg_match("/(?:^|-)([0-9]{8})$/D", $extensionDirectory, $matches) !== 1
) {
    exit(1);
}
echo $matches[1];
') || arp_fail 'Unable to derive the PHP API from the extension directory'
[ "${arp_actual_php_api}" = "${arp_expected_php_api}" ] \
    || arp_fail "PHP API mismatch: expected ${arp_expected_php_api}; found ${arp_actual_php_api}"

arp_actual_thread_safety=$(php -r 'echo PHP_ZTS ? "zts" : "nts";')
[ "${arp_actual_thread_safety}" = "${arp_expected_thread_safety}" ] \
    || arp_fail \
        "PHP thread-safety mismatch: expected ${arp_expected_thread_safety}; found ${arp_actual_thread_safety}"

arp_composer_output=$(composer --version --no-ansi 2>/dev/null)
case "${arp_composer_output}" in
    "Composer version ${arp_expected_composer} "*) ;;
    *) arp_fail "Composer version mismatch: expected ${arp_expected_composer}; found ${arp_composer_output}" ;;
esac

arp_machine=$(uname -m)
case "${arp_machine}" in
    x86_64) arp_architecture='linux/amd64' ;;
    *) arp_fail "Unsupported runner architecture: ${arp_machine}" ;;
esac
arp_log "validated runner architecture ${arp_architecture} (${arp_machine})"

[ -f composer.lock ] || arp_fail 'Composer lock is missing'
arp_composer_lock_output=$(sha256sum composer.lock)
arp_actual_composer_lock_sha256=${arp_composer_lock_output%% *}
[ "${arp_actual_composer_lock_sha256}" = "${arp_expected_composer_lock_sha256}" ] \
    || arp_fail \
        'Composer lock changed after the PHP CI bootstrap projection was generated; run arp-standards update'

arp_log 'verifying image-baseline extensions'
arp_assert_loaded 'bz2' 'ctype' 'curl' 'date' 'dom' 'fileinfo' 'filter' 'hash' 'iconv' 'json' 'libxml' 'mbstring' 'mysqlnd' 'openssl' 'pcre' 'PDO' 'pdo_sqlite' 'Phar' 'posix' 'random' 'readline' 'Reflection' 'session' 'SimpleXML' 'sodium' 'SPL' 'sqlite3' 'tokenizer' 'xml' 'xmlreader' 'xmlwriter' 'Zend OPcache' 'zip' 'zlib'

arp_log 'verifying the complete prepared extension set'

if [ "${arp_action}" = 'verify' ]; then
    [ -f vendor/autoload.php ] \
        || arp_fail 'Prepared vendor artifact is missing: vendor/autoload.php'
    arp_fingerprint_path="${ARP_PHP_PLATFORM_DIR}/php-ci-fingerprint.json"
    [ -f "${arp_fingerprint_path}" ] \
        || arp_fail "Prepared platform fingerprint is missing: ${arp_fingerprint_path}"
    php -r '
$path = $argv[1];
$payload = json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
$fingerprint = $payload["fingerprint_sha256"] ?? null;
unset($payload["fingerprint_sha256"]);
$actualFingerprint = hash(
    "sha256",
    json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
);
$expectedExtensions = json_decode($argv[8], true, 512, JSON_THROW_ON_ERROR);
$actualExtensions = array_map(
    static fn (array $extension): array => [
        "package" => $extension["package"] ?? null,
        "loaded_name" => $extension["loaded_name"] ?? null,
        "expected_version" => $extension["expected_version"] ?? null,
        "provision_method" => $extension["provision_method"] ?? null,
    ],
    $payload["extensions"] ?? [],
);
$valid = ($payload["\$schema"] ?? null) === "php-ci-fingerprint.schema.json"
    && ($payload["schema_version"] ?? null) === 1
    && ($payload["compatibility_profile"] ?? null) === $argv[2]
    && ($payload["image"]["reference"] ?? null) === $argv[3]
    && ($payload["image"]["sha256"] ?? null) === $argv[4]
    && ($payload["php"]["version"] ?? null) === PHP_VERSION
    && ($payload["php"]["api"] ?? null) === $argv[7]
    && ($payload["php"]["thread_safety"] ?? null) === (PHP_ZTS ? "zts" : "nts")
    && ($payload["composer"]["version"] ?? null) === $argv[5]
    && ($payload["architecture"]["id"] ?? null) === $argv[6]
    && ($payload["architecture"]["machine"] ?? null) === php_uname("m")
    && ($payload["composer_lock_sha256"] ?? null) === hash_file("sha256", "composer.lock")
    && $actualExtensions === $expectedExtensions
    && is_string($fingerprint)
    && hash_equals($actualFingerprint, $fingerprint);
exit($valid ? 0 : 1);
' \
        "${arp_fingerprint_path}" \
        'php84-modern' \
        'composer:2.8.10@sha256:20462d70afcfa999ad75dbd9333194067f4d869078bdb37430339e8d97e541d6' \
        '20462d70afcfa999ad75dbd9333194067f4d869078bdb37430339e8d97e541d6' \
        '2.8.10' \
        "${arp_architecture}" \
        "${arp_actual_php_api}" \
        '[{"package":"ext-bz2","loaded_name":"bz2","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-ctype","loaded_name":"ctype","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-curl","loaded_name":"curl","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-date","loaded_name":"date","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-dom","loaded_name":"dom","expected_version":"20031129","provision_method":"image-baseline"},{"package":"ext-fileinfo","loaded_name":"fileinfo","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-filter","loaded_name":"filter","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-hash","loaded_name":"hash","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-iconv","loaded_name":"iconv","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-json","loaded_name":"json","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-libxml","loaded_name":"libxml","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-mbstring","loaded_name":"mbstring","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-mysqlnd","loaded_name":"mysqlnd","expected_version":"0","provision_method":"image-baseline"},{"package":"ext-openssl","loaded_name":"openssl","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-pcre","loaded_name":"pcre","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-pdo","loaded_name":"PDO","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-pdo_sqlite","loaded_name":"pdo_sqlite","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-phar","loaded_name":"Phar","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-posix","loaded_name":"posix","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-random","loaded_name":"random","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-readline","loaded_name":"readline","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-reflection","loaded_name":"Reflection","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-session","loaded_name":"session","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-simplexml","loaded_name":"SimpleXML","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-sodium","loaded_name":"sodium","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-spl","loaded_name":"SPL","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-sqlite3","loaded_name":"sqlite3","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-tokenizer","loaded_name":"tokenizer","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-xml","loaded_name":"xml","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-xmlreader","loaded_name":"xmlreader","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-xmlwriter","loaded_name":"xmlwriter","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-zend-opcache","loaded_name":"Zend OPcache","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-zip","loaded_name":"zip","expected_version":"1.22.6","provision_method":"image-baseline"},{"package":"ext-zlib","loaded_name":"zlib","expected_version":"8.4.11","provision_method":"image-baseline"}]' \
        || arp_fail 'Prepared platform fingerprint failed verification'
    arp_log 'downstream platform verification complete'
    exit 0
fi

arp_log 'installing Composer dependencies against the prepared platform'
composer install \
    --no-interaction \
    --no-progress \
    --no-ansi \
    --prefer-dist \
    --no-scripts

arp_log 'checking locked Composer platform requirements'
composer check-platform-reqs --lock

arp_log 'writing the verified PHP platform fingerprint'
mkdir -p "${ARP_PHP_PLATFORM_DIR}"
php -r '
$extensionDefinitions = json_decode($argv[8], true, 512, JSON_THROW_ON_ERROR);
$extensions = [];

foreach ($extensionDefinitions as $definition) {
    $loadedName = $definition["loaded_name"];
    $actualVersion = phpversion($loadedName);
    $extensions[] = [
        "package" => $definition["package"],
        "loaded_name" => $loadedName,
        "version" => $actualVersion === false ? null : $actualVersion,
        "expected_version" => $definition["expected_version"],
        "provision_method" => $definition["provision_method"],
    ];
}

$payload = [
    "\$schema" => "php-ci-fingerprint.schema.json",
    "schema_version" => 1,
    "compatibility_profile" => $argv[1],
    "image" => ["reference" => $argv[2], "sha256" => $argv[3]],
    "php" => [
        "version" => PHP_VERSION,
        "api" => $argv[7],
        "thread_safety" => PHP_ZTS ? "zts" : "nts",
    ],
    "composer" => ["version" => $argv[4]],
    "architecture" => ["id" => $argv[5], "machine" => php_uname("m")],
    "composer_lock_sha256" => hash_file("sha256", "composer.lock"),
    "extensions" => $extensions,
];
$payload["fingerprint_sha256"] = hash(
    "sha256",
    json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
);
file_put_contents(
    $argv[6],
    json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n",
);
' \
    'php84-modern' \
    'composer:2.8.10@sha256:20462d70afcfa999ad75dbd9333194067f4d869078bdb37430339e8d97e541d6' \
    '20462d70afcfa999ad75dbd9333194067f4d869078bdb37430339e8d97e541d6' \
    '2.8.10' \
    "${arp_architecture}" \
    "${ARP_PHP_PLATFORM_DIR}/php-ci-fingerprint.json" \
    "${arp_actual_php_api}" \
    '[{"package":"ext-bz2","loaded_name":"bz2","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-ctype","loaded_name":"ctype","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-curl","loaded_name":"curl","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-date","loaded_name":"date","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-dom","loaded_name":"dom","expected_version":"20031129","provision_method":"image-baseline"},{"package":"ext-fileinfo","loaded_name":"fileinfo","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-filter","loaded_name":"filter","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-hash","loaded_name":"hash","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-iconv","loaded_name":"iconv","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-json","loaded_name":"json","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-libxml","loaded_name":"libxml","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-mbstring","loaded_name":"mbstring","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-mysqlnd","loaded_name":"mysqlnd","expected_version":"0","provision_method":"image-baseline"},{"package":"ext-openssl","loaded_name":"openssl","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-pcre","loaded_name":"pcre","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-pdo","loaded_name":"PDO","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-pdo_sqlite","loaded_name":"pdo_sqlite","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-phar","loaded_name":"Phar","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-posix","loaded_name":"posix","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-random","loaded_name":"random","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-readline","loaded_name":"readline","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-reflection","loaded_name":"Reflection","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-session","loaded_name":"session","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-simplexml","loaded_name":"SimpleXML","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-sodium","loaded_name":"sodium","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-spl","loaded_name":"SPL","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-sqlite3","loaded_name":"sqlite3","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-tokenizer","loaded_name":"tokenizer","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-xml","loaded_name":"xml","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-xmlreader","loaded_name":"xmlreader","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-xmlwriter","loaded_name":"xmlwriter","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-zend-opcache","loaded_name":"Zend OPcache","expected_version":"8.4.11","provision_method":"image-baseline"},{"package":"ext-zip","loaded_name":"zip","expected_version":"1.22.6","provision_method":"image-baseline"},{"package":"ext-zlib","loaded_name":"zlib","expected_version":"8.4.11","provision_method":"image-baseline"}]'

arp_log 'platform preparation complete'