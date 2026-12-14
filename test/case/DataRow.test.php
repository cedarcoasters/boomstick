<?php

namespace BoomStickTest;

use BoomStick\Lib\Data\Db\ConnectMySQL;
use BoomStick\Lib\Data\Db\ConnectSQLite;
use BoomStick\Lib\Data\FieldOverride;
use BoomStick\Lib\Test\Kase;

final class DataRowTest extends Kase
{
	public function testInsertWhenIdIsNew()
	{
		$this->withTable(function($conn, $table) {
			$row = $conn->initRow()->fromTable($table);
			$row->id = 'NEW';
			$row->name = 'Ada';
			$row->qty = 5;
			$row->code = 'abc-key';
			$result = $row->save();

			$this->assertValueEquals('success', $result['status']);
			$this->assertTrue((int)$result['id_created'] > 0);
			$found = $conn->initRow()->fromTable($table)->byField('code', 'abc-key');
			$this->assertValueEquals('Ada', $found->name->value);
		});
	}

	public function testUpdateSkipsUnchangedNumericValues()
	{
		$this->withTable(function($conn, $table) {
			$id = $this->insertRaw($conn, $table, 'Ada', 5, 'num-1');
			$loaded = $conn->initRow()->fromTable($table)->byId($id);
			$current = $loaded->qty->value;
			$loaded->qty = is_int($current) ? (string)$current : (int)$current;
			$loaded->name = $loaded->name->value;
			$same = $loaded->save();
			$this->assertTrue($same['fields_updated'] === []);

			$loaded->name = 'Changed';
			$changed = $loaded->save();
			$this->assertTrue(array_key_exists('name', $changed['fields_updated']));
			$this->assertFalse(array_key_exists('qty', $changed['fields_updated']));
			$this->assertValueEquals('Changed', $conn->initRow()->fromTable($table)->byId($id)->name->value);
		});
	}

	public function testByFieldZeroAndAmbiguous()
	{
		$this->withTable(function($conn, $table) {
			$this->insertRaw($conn, $table, 'One', 1, 'dup');
			$this->insertRaw($conn, $table, 'Two', 2, 'dup');

			$missing = false;
			try {
				$conn->initRow()->fromTable($table)->byField('code', 'missing');
			}
			catch(\OutOfBoundsException $e) {
				$missing = (stripos($e->getMessage(), 'no records exist') !== false);
			}
			$this->assertTrue($missing);
			$this->assertFalse($conn->initRow()->fromTable($table)->existsByField('code', 'missing'));

			$ambiguous = false;
			try {
				$conn->initRow()->fromTable($table)->existsByField('code', 'dup');
			}
			catch(\OutOfBoundsException $e) {
				$ambiguous = (stripos($e->getMessage(), 'ambiguous') !== false);
			}
			$this->assertTrue($ambiguous);
		});
	}

	public function testByWhereLoadsOneRow()
	{
		$this->withTable(function($conn, $table) {
			$this->insertRaw($conn, $table, 'Ada', 5, 'where-1');
			$row = $conn->initRow()->fromTable($table)->byWhere('`code` = :code', [':code' => 'where-1']);
			$this->assertValueEquals('Ada', $row->valueFor('name'));
		});
	}

	public function testByWhereFragmentRules()
	{
		$this->withTable(function($conn, $table) {
			$this->insertRaw($conn, $table, 'Ada', 5, 'frag-1');
			$row = $conn->initRow()->fromTable($table)->byWhere('name = :name', [':name' => 'Ada']);
			$this->assertValueEquals('Ada', $row->valueFor('name'));

			$caught = false;
			try {
				$conn->initRow()->fromTable($table)->byWhere('name = :name;', [':name' => 'Ada']);
			}
			catch(\InvalidArgumentException $e) {
				$caught = true;
			}
			$this->assertTrue($caught);
		});
	}

	public function testImmutableValueIsNotWritten()
	{
		$this->withTable(function($conn, $table) {
			$id = $this->insertRaw($conn, $table, 'Ada', 1, 'imm-1');
			$loaded = $conn->initRow()->fromTable($table)->byId($id);
			$loaded->setImmutable(['name']);
			$loaded->name = 'Changed';
			$saved = $loaded->save();
			$this->assertValueEquals('success', $saved['status']);
			$this->assertValueEquals('Ada', $conn->initRow()->fromTable($table)->byId($id)->name->value);

			$loaded = $conn->initRow()->fromTable($table)->byId($id);
			$loaded->setImmutable(['name']);
			$loaded->name = 'Forced';
			$forced = $loaded->save(true);
			$this->assertValueEquals('success', $forced['status']);
			$this->assertValueEquals('Ada', $conn->initRow()->fromTable($table)->byId($id)->name->value);
		});
	}

	public function testValidateFuncRunsWithoutPreSave()
	{
		$this->withTable(function($conn, $table) {
			$id = $this->insertRaw($conn, $table, 'Ada', 1, 'val-1');
			$config = new \stdClass();
			$config->name = FieldOverride::new()->validateFunc(function($value) {
				if($value === 'nope') {
					throw new \ValueError('rejected');
				}
			});
			$row = $conn->initRow($config)->fromTable($table)->byId($id);
			$row->name = 'nope';
			$result = $row->save();
			$this->assertValueEquals('error', $result['status']);
			$this->assertTrue(isset($result['fields_with_error']['name']));
			$this->assertValueEquals('Ada', $conn->initRow()->fromTable($table)->byId($id)->name->value);
		});
	}

	public function testSaveForceSkipsValidateFunc()
	{
		$this->withTable(function($conn, $table) {
			$id = $this->insertRaw($conn, $table, 'Ada', 1, 'force-1');
			$config = new \stdClass();
			$config->name = FieldOverride::new()->validateFunc(function($value) {
				if($value === 'nope') {
					throw new \ValueError('rejected');
				}
			});
			$row = $conn->initRow($config)->fromTable($table)->byId($id);
			$row->name = 'nope';
			$result = $row->save(true);
			$this->assertValueEquals('success', $result['status']);
			$this->assertValueEquals('nope', $conn->initRow()->fromTable($table)->byId($id)->name->value);
		});
	}

	public function testRequiredRejectsEmptyString()
	{
		$this->withTable(function($conn, $table) {
			$id = $this->insertRaw($conn, $table, 'Ada', 1, 'req-1');
			$config = new \stdClass();
			$config->name = FieldOverride::new()->required(true);
			$row = $conn->initRow($config)->fromTable($table)->byId($id);
			$row->name = '';
			$result = $row->save();
			$this->assertValueEquals('error', $result['status']);
			$this->assertTrue(str_contains($result['fields_with_error']['name']['message'], 'is required.'));
		});
	}

	public function testRequiredIfReplacesRequiredFlag()
	{
		$this->withTable(function($conn, $table) {
			$id = $this->insertRaw($conn, $table, 'no', 1, 'if-1');
			$config = new \stdClass();
			$config->code = FieldOverride::new()->required(true)->requiredIf('name', 'yes');

			$row = $conn->initRow($config)->fromTable($table)->byId($id);
			$row->code = '';
			$clear = $row->save();
			$this->assertValueEquals('success', $clear['status']);

			$row = $conn->initRow($config)->fromTable($table)->byId($id);
			$row->name = 'yes';
			$row->code = '';
			$blocked = $row->save();
			$this->assertValueEquals('error', $blocked['status']);
			$this->assertTrue(str_contains($blocked['fields_with_error']['code']['message'], 'is required.'));
		});
	}

	public function testMissingRequiredIfFieldThrows()
	{
		$this->withTable(function($conn, $table) {
			$id = $this->insertRaw($conn, $table, 'Ada', 1, 'miss-1');
			$config = new \stdClass();
			$config->name = FieldOverride::new()->requiredIf('missing_col', 'yes');
			$row = $conn->initRow($config)->fromTable($table)->byId($id);
			$caught = false;
			try {
				$row->save();
			}
			catch(\ValueError $e) {
				$caught = str_contains($e->getMessage(), 'does not exist');
			}
			$this->assertTrue($caught);
		});
	}

	public function testDeleteAndNewIdGuard()
	{
		$this->withTable(function($conn, $table) {
			$id = $this->insertRaw($conn, $table, 'Ada', 1, 'del-1');
			$loaded = $conn->initRow()->fromTable($table)->byId($id);
			$loaded->id = 'NEW';
			$caught = false;
			try {
				$loaded->delete();
			}
			catch(\LogicException $e) {
				$caught = true;
			}
			$this->assertTrue($caught);
			$this->assertTrue($conn->initRow()->fromTable($table)->existsByField('code', 'del-1'));

			$conn->initRow()->fromTable($table)->byId($id)->delete();
			$this->assertFalse($conn->initRow()->fromTable($table)->existsByField('code', 'del-1'));
		});
	}

	public function testFieldSetOmitsColumns()
	{
		$this->withTable(function($conn, $table) {
			$row = $conn->initRow(fieldSet:['id', 'name'])->fromTable($table);
			$this->assertFalse(array_key_exists('qty', $row->fields()));
			$caught = false;
			try {
				$row->qty;
			}
			catch(\OutOfBoundsException $e) {
				$caught = true;
			}
			$this->assertTrue($caught);
		});
	}

	public function testBadTableNameThrows()
	{
		$this->withTable(function($conn, $table) {
			$caught = false;
			try {
				$conn->initRow()->fromTable('bad-name');
			}
			catch(\InvalidArgumentException $e) {
				$caught = true;
			}
			$this->assertTrue($caught);
		});
	}

	public function testAttributeHelpersAndIsNew()
	{
		$this->withTable(function($conn, $table) {
			$id = $this->insertRaw($conn, $table, 'Ada', 1, 'attr-1');
			$row = $conn->initRow()->fromTable($table)->byId($id);
			$row->setImmutable(['name'])->setHidden(['code'])->setIgnore(['qty']);
			$this->assertTrue($row->name->immutable === true);
			$this->assertTrue($row->code->hidden === true);
			$this->assertTrue($row->qty->ignore === true);
			$this->assertValueEquals('Ada', $row->valueFor('name'));

			$config = new \stdClass();
			$config->id = FieldOverride::new()->onNewFunc(function() {
				return 'NEW';
			});
			$fresh = $conn->initRow($config)->fromTable($table)->isNew();
			$this->assertValueEquals('NEW', $fresh->id->value);
		});
	}

	public function testSQLiteInsertPageAndDelete()
	{
		$path = sys_get_temp_dir().'/boomstick-kase-'.bin2hex(random_bytes(4)).'.sqlite';
		$setup = new \PDO('sqlite:'.$path);
		$setup->exec('CREATE TABLE kase_sql_row (id integer PRIMARY KEY, name text)');
		try {
			$conn = new ConnectSQLite($path);
			$row = $conn->initRow()->fromTable('kase_sql_row');
			$row->id = 'NEW';
			$row->name = 'Ada';
			$saved = $row->save();
			$this->assertValueEquals('success', $saved['status']);

			$page = $conn->initLyst()->fromTable('kase_sql_row')->page(1, 10);
			$this->assertValueEquals(1, $page->row_count);
			$this->assertValueEquals('Ada', $page->table_data[0]['name']);

			$conn->initRow()->fromTable('kase_sql_row')->byId($saved['id_created'])->delete();
			$this->assertFalse($conn->initRow()->fromTable('kase_sql_row')->existsByField('name', 'Ada'));
		}
		finally {
			unset($setup);
			if(is_file($path)) {
				unlink($path);
			}
		}
	}

	private function insertRaw($conn, $table, $name, $qty, $code)
	{
		$stmt = $conn->pdo->prepare('INSERT INTO `'.$table.'` (`name`, `qty`, `code`) VALUES (:name, :qty, :code)');
		$stmt->execute([':name' => $name, ':qty' => $qty, ':code' => $code]);
		return $conn->pdo->lastInsertId();
	}

	private function withTable(callable $fn)
	{
		$conn = $this->mysql();
		$table = 'kase_row_main';
		$conn->pdo->exec('DROP TABLE IF EXISTS `'.$table.'`');
		$conn->pdo->exec(
			'CREATE TABLE `'.$table.'` ('
			.'id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,'
			.'name VARCHAR(40) NOT NULL,'
			.'qty INT NOT NULL DEFAULT 0,'
			.'code VARCHAR(40) NULL,'
			.'time_created TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,'
			.'time_modified TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'
			.')'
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
