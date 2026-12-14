<?php

namespace BoomStickTest;

use BoomStick\Lib\Data\Db\ConnectMySQL;
use BoomStick\Lib\Data\Db\ConnectSQLite;
use BoomStick\Lib\Data\Db\Lyst;
use BoomStick\Lib\Data\Db\Row;
use BoomStick\Lib\Data\FieldOverride;
use BoomStick\Lib\Test\Kase;

final class DataLystTest extends Kase
{
	public function testPagePayload()
	{
		$this->withRows(function($conn, $table) {
			$config = new \stdClass();
			$config->name = FieldOverride::new()->label('Title');
			$page = $conn->initLyst($config)->fromTable($table)->page(1, 10, ['name ASC']);

			foreach([
				'page', 'count', 'total_records', 'total_pages', 'row_count', 'row_total',
				'has_next', 'has_prev', 'fields', 'labels_by_field', 'labelsRaw_by_field',
				'fields_by_label', 'fields_by_labelRaw', 'lengths_by_field', 'table_data',
				'table_dataRaw', 'table_header_data'
			] as $key) {
				$this->assertTrue(property_exists($page, $key));
			}

			$this->assertValueEquals(3, $page->row_total);
			$this->assertValueEquals(3, $page->row_count);
			$this->assertTrue(is_array($page->table_data[0]));
			$this->assertValueEquals('Title', $page->labels_by_field['name']);
			$this->assertValueEquals(7, $page->lengths_by_field['name']);
			$this->assertTrue($page->table_header_data === []);

			$objects = $conn->initLyst()->fromTable($table)->page(1, 10, ['name ASC'], dataOnly:false);
			$this->assertInstanceOf(Row::class, $objects->table_data[0]);

			$second = $conn->initLyst()->fromTable($table)->page(2, 1, ['name ASC']);
			$this->assertTrue($second->has_prev === true);
			$this->assertTrue($second->has_next === true);
			$this->assertValueEquals('Bravo', $second->table_data[0]['name']);
		});
	}

	public function testCountCapAndEmptyPage()
	{
		$this->withRows(function($conn, $table) {
			$wide = $conn->initLyst()->fromTable($table)->page(1, 500);
			$this->assertValueEquals(100, $wide->count);
			$narrow = $conn->initLyst()->fromTable($table)->page(1, 0);
			$this->assertValueEquals(1, $narrow->count);
		});

		$conn = $this->mysql();
		$empty = 'kase_lyst_empty';
		$conn->pdo->exec('DROP TABLE IF EXISTS `'.$empty.'`');
		$conn->pdo->exec('CREATE TABLE `'.$empty.'` (id INT NOT NULL AUTO_INCREMENT PRIMARY KEY, name VARCHAR(40) NOT NULL)');
		try {
			$lyst = $conn->initLyst()->fromTable($empty);
			$page = $lyst->page(1, 10);
			$this->assertValueEquals(0, $page->total_records);
			$this->assertValueEquals(0, $page->row_count);
			$this->assertTrue($page->has_next === false);
			$this->assertTrue($lyst->page(1, 10, valuesOnly:true) === []);
		}
		finally {
			$conn->pdo->exec('DROP TABLE IF EXISTS `'.$empty.'`');
		}
	}

	public function testWhereOrderAndForSelect()
	{
		$this->withRows(function($conn, $table) {
			$lyst = $conn->initLyst()->fromTable($table);
			$matched = $lyst->page(1, 10, ['name ASC'], [
				 '`name` = :name' => [':name' => 'Alpha']
				,'`qty` = :qty'   => [':qty' => 1]
			]);
			$this->assertValueEquals(1, $matched->row_count);
			$this->assertValueEquals('Alpha', $matched->table_data[0]['name']);

			$caught = false;
			try {
				$lyst->page(1, 10, [], 'name = 1');
			}
			catch(\InvalidArgumentException $e) {
				$caught = true;
			}
			$this->assertTrue($caught);

			$badOrder = false;
			try {
				$lyst->page(1, 10, ['name;drop']);
			}
			catch(\InvalidArgumentException $e) {
				$badOrder = true;
			}
			$this->assertTrue($badOrder);

			$badField = false;
			try {
				$lyst->page(1, 10, [], [], ['nope']);
			}
			catch(\InvalidArgumentException $e) {
				$badField = true;
			}
			$this->assertTrue($badField);

			$parameter = (new \ReflectionMethod(Lyst::class, 'distinct'))->getParameters()[2];
			$this->assertValueEquals('valuesOnly', $parameter->getName());

			$list = $lyst->forSelect('id', 'name');
			$this->assertValueEquals(['Alpha', 'Bravo', 'Charlie'], array_values($list));

			$filtered = $lyst->forSelect('id', 'name', false, [], ['`name` = :name' => [':name' => 'Alpha']]);
			$this->assertValueEquals(['Alpha'], array_values($filtered));

			$json = $lyst->forSelect('id', 'name', false, [], ['`name` = :name' => [':name' => 'Alpha']], true);
			$this->assertTrue(is_string($json));
			$this->assertValueEquals('Alpha', array_values(json_decode($json, true))[0]);
		});
	}

	public function testWhereFragmentRules()
	{
		$this->withRows(function($conn, $table) {
			$lyst = $conn->initLyst()->fromTable($table);
			$matched = $lyst->page(1, 10, [], [
				'name = :name' => [':name' => 'Alpha']
			]);
			$this->assertValueEquals(1, $matched->row_count);
			$this->assertValueEquals('Alpha', $matched->table_data[0]['name']);

			$caught = false;
			try {
				$lyst->page(1, 10, [], ['name = :name;' => [':name' => 'Alpha']]);
			}
			catch(\InvalidArgumentException $e) {
				$caught = true;
			}
			$this->assertTrue($caught);
		});
	}

	public function testSQLitePage()
	{
		$path = sys_get_temp_dir().'/boomstick-kase-'.bin2hex(random_bytes(4)).'.sqlite';
		$setup = new \PDO('sqlite:'.$path);
		$setup->exec('CREATE TABLE kase_sql_lyst (id integer PRIMARY KEY, name text)');
		try {
			$conn = new ConnectSQLite($path);
			$row = $conn->initRow()->fromTable('kase_sql_lyst');
			$row->id = 'NEW';
			$row->name = 'Ada';
			$saved = $row->save();
			$page = $conn->initLyst()->fromTable('kase_sql_lyst')->page(1, 10);
			$this->assertValueEquals(1, $page->row_count);
			$this->assertValueEquals('Ada', $page->table_data[0]['name']);
			$conn->initRow()->fromTable('kase_sql_lyst')->byId($saved['id_created'])->delete();
			$this->assertValueEquals(0, $conn->initLyst()->fromTable('kase_sql_lyst')->page(1, 10)->row_total);
		}
		finally {
			unset($setup);
			if(is_file($path)) {
				unlink($path);
			}
		}
	}

	private function withRows(callable $fn)
	{
		$conn = $this->mysql();
		$table = 'kase_lyst_main';
		$conn->pdo->exec('DROP TABLE IF EXISTS `'.$table.'`');
		$conn->pdo->exec(
			'CREATE TABLE `'.$table.'` ('
			.'id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,'
			.'name VARCHAR(40) NOT NULL,'
			.'qty INT NOT NULL DEFAULT 0'
			.')'
		);
		$conn->pdo->exec(
			'INSERT INTO `'.$table.'` (`name`, `qty`) VALUES '
			."('Charlie', 1), ('Alpha', 1), ('Bravo', 2)"
		);
		try {
			$fn($conn, $table);
		}
		finally {
			$conn->pdo->exec('DROP TABLE IF EXISTS `'.$table.'`');
		}
	}

	private function mysql()
	{
		$text = file_get_contents(dirname(BSROOT).'/AGENTS.md');
		preg_match('/Test MySQL Database:\s*(\S+)/', $text, $database);
		preg_match('/Test MySQL Username:\s*(\S+)/', $text, $username);
		preg_match('/Test MySQL Password:\s*(\S+)/', $text, $password);
		return new ConnectMySQL(
			 'mysql:host=localhost;dbname='.$database[1].';charset=utf8mb4'
			,$username[1]
			,$password[1]
		);
	}
}
