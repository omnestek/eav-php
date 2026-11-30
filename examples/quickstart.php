<?php

declare(strict_types=1);

use Omnestek\Phpeav\Dto\EntityDto;
use Omnestek\Phpeav\Dto\ValueType;
use Omnestek\Phpeav\Persistence\PdoEavRepository;
use Omnestek\Phpeav\Persistence\Schema;
use Omnestek\Phpeav\Services\MetaService;
use Omnestek\Phpeav\Services\OnticService;

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    $autoload = dirname(__DIR__, 3) . '/autoload.php';
}
if (!is_file($autoload)) {
    throw new RuntimeException('Install the package with Composer before running the example.');
}
require $autoload;

$dsn = getenv('EAV_TEST_DSN');
if ($dsn === false || !str_starts_with($dsn, 'mysql:')) {
    throw new InvalidArgumentException('Set EAV_TEST_DSN to a disposable MySQL database.');
}

$connection = new PDO($dsn, getenv('EAV_TEST_USER') ?: '', getenv('EAV_TEST_PASSWORD') ?: '');
Schema::install($connection);
$runtimeUser = getenv('EAV_TEST_RUNTIME_USER');
if ($runtimeUser === false || $runtimeUser === '') {
    throw new InvalidArgumentException('Set EAV_TEST_RUNTIME_USER to an account restricted to data operations.');
}
$runtimeConnection = new PDO($dsn, $runtimeUser, getenv('EAV_TEST_RUNTIME_PASSWORD') ?: '');
$repository = new PdoEavRepository($runtimeConnection);
$metadata = new MetaService($repository);
$entities = new OnticService($repository);
$typeId = 2140000000;

$metadata->registerType($typeId, 'quickstart_product');
$metadata->registerAttribute($typeId, 'name', ValueType::Varchar);
$metadata->registerAttribute($typeId, 'price', ValueType::Decimal);

$entities->save(
    (new EntityDto())->setEntityType($typeId)->setEntityId(1)
        ->setAttributes(['name' => 'Mesa', 'price' => '29.95'])
);
$entities->update($typeId, 1, ['name' => 'Mesa alta']);

$attributes = $entities->get($typeId, 1)->getAttributes();
if (count($attributes) !== 2 || ($attributes['name'] ?? null) !== 'Mesa alta'
    || ($attributes['price'] ?? null) !== '29.950000') {
    throw new RuntimeException('The values read from MySQL do not match the example.');
}

echo json_encode($attributes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), PHP_EOL;
