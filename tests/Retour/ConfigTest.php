<?php

namespace Kirby\Retour;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Config::class)]
class ConfigTest extends TestCase
{
	public function testData(): void
	{
		$app = $this->kirby->clone([
			'options' => [
				'distantnative.retour.config' => $file = __DIR__ . '/fixtures/redirects.yml'
			]
		]);
		$config = Retour::instance($app)->config();
		$data   = $config->data();
		$this->assertCount(3, $data['redirects']);
		$this->assertCount(3, $config->data('redirects'));
	}

	public function testFile(): void
	{
		$config = Retour::instance()->config();
		$this->assertSame(__DIR__ . '/tmp/site/config/retour.yml', $config->file());

		$app = $this->kirby->clone([
			'options' => [
				'distantnative.retour.config' => $file = __DIR__ . '/tmp/meow.json'
			]
		]);
		$config = Retour::instance($app)->config();
		$this->assertSame($file, $config->file());

		$app = $this->kirby->clone([
			'options' => [
				'distantnative.retour.config' => fn () => $file
			]
		]);
		$config = Retour::instance($app)->config();
		$this->assertSame($file, $config->file());
	}

	public function testWrite(): void
	{
		$app = $this->kirby->clone([
			'options' => [
				'distantnative.retour.config' => $file = __DIR__ . '/tmp/test.yml'
			]
		]);
		$config = Retour::instance($app)->config();
		$data   = $config->data();
		$this->assertSame([], $data);

		$data = $config->write($new = ['foo' => 'bar']);
		$this->assertSame($new, $data);
		$this->assertSame($new, $config->data());

		$data = $config->write('foo', 'new');
		$this->assertSame(['foo' => 'new'], $data);
		$this->assertSame(['foo' => 'new'], $config->data());
	}

	public function testWriteCreatesNestedConfigDirectory(): void
	{
		$app = $this->kirby->clone([
			'options' => [
				'distantnative.retour.config' => $file = __DIR__ . '/tmp/content/_retour/redirects.yaml'
			]
		]);
		$config = Retour::instance($app)->config();

		$data = $config->write([
			'redirects' => [
				[
					'from'   => 'about',
					'to'     => '/',
					'status' => 301
				]
			]
		]);

		$this->assertSame('about', $data['redirects'][0]['from']);
		$this->assertFileExists($file);
	}

	public function testReadUsesCustomReader(): void
	{
		$expected = [
			'redirects' => [
				[
					'from'   => 'about',
					'to'     => '/',
					'status' => 301
				]
			]
		];

		$app = $this->kirby->clone([
			'options' => [
				'distantnative.retour.config' => $file = __DIR__ . '/tmp/redirects.yaml',
				'distantnative.retour.reader' => function (string $actualFile) use ($expected, &$file): array {
					ConfigTest::assertSame($file, $actualFile);
					return $expected;
				}
			]
		]);

		$config = Retour::instance($app)->config();
		$this->assertSame($expected, $config->data());
	}

	public function testWriteUsesCustomWriter(): void
	{
		$captured = [];

		$app = $this->kirby->clone([
			'options' => [
				'distantnative.retour.config' => $file = __DIR__ . '/tmp/redirects.yaml',
				'distantnative.retour.writer' => function (string $actualFile, array $data) use (&$captured, &$file): bool {
					$captured = [
						'file' => $actualFile,
						'data' => $data
					];
					file_put_contents($actualFile, json_encode($data));
					return true;
				}
			]
		]);

		$config = Retour::instance($app)->config();
		$data = $config->write([
			'redirects' => [
				[
					'from'   => 'about',
					'to'     => '/',
					'status' => 301
				]
			]
		]);

		$this->assertSame($file, $captured['file']);
		$this->assertSame($data, $captured['data']);
		$this->assertFileExists($file);
	}
}
