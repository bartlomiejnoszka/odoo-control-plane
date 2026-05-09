<?php

namespace Deployer;

require 'recipe/symfony.php';

set('application', 'odoo-control-plane');
set('repository', 'git@gitlab.com:plantesoft/odoodeployplatform.git');
set('branch', 'main');

set('default_timeout', 600);
set('keep_releases', 5);
set('odoo_instance_base_domain', static fn (): string => getenv('ODOO_INSTANCE_BASE_DOMAIN') ?: 'ogrodeus.pl');

set('bin/php', '/usr/bin/php8.4');
set('bin/composer', '{{bin/php}} /usr/local/bin/composer');
set('composer_options', '--verbose --prefer-dist --no-progress --no-interaction --no-dev --optimize-autoloader');

set('env', static fn (): array => [
    'APP_ENV' => 'prod',
    'APP_DEBUG' => '0',
    'ODOO_INSTANCE_BASE_DOMAIN' => get('odoo_instance_base_domain'),
]);

set('shared_files', [
    '.env.local',
]);

set('shared_dirs', [
    'var/log',
]);

set('writable_dirs', [
    'var',
    'var/cache',
    'var/log',
]);

set('http_user', 'www-data');
set('http_group', 'www-data');
set('writable_mode', 'acl');
set('writable_use_sudo', false);

host('Plantesoftus')
    ->setHostname('188.68.236.164')
    ->setRemoteUser('root')
    ->setPort(2422)
    ->setIdentityFile('~/.ssh/serverrapid_prod')
    ->set('domain', 'odoo-control-plane.ogrodeus.pl')
    ->set('odoo_instance_base_domain', static fn (): string => getenv('ODOO_INSTANCE_BASE_DOMAIN') ?: 'ogrodeus.pl')
    ->setDeployPath('/var/www/plantesoftus');

desc('Compile Symfony AssetMapper assets');
task('deploy:assets', function (): void {
    run('cd {{release_or_current_path}} && {{bin/console}} asset-map:compile {{console_options}}');
});

desc('Reload PHP-FPM');
task('php-fpm:reload', function (): void {
    run('systemctl reload php8.4-fpm');
});

desc('Restart the Symfony Messenger worker');
task('messenger:restart', function (): void {
    run('systemctl restart plantesoftus-messenger.service');
});

before('deploy:cache:clear', 'deploy:dump-env');
after('deploy:vendors', 'deploy:assets');
after('deploy:cache:clear', 'database:migrate');
after('deploy:symlink', 'php-fpm:reload');
after('deploy:symlink', 'messenger:restart');
after('deploy:failed', 'deploy:unlock');
