<?php
declare(strict_types=1);

namespace mFramework\Tests\Database;

use mFramework\Database\Attribute\Field;
use mFramework\Database\Attribute\Table;
use mFramework\Database\Connection;
use mFramework\Database\Record;
use mFramework\Utility\Paginator;
use PHPUnit\Framework\TestCase;

#[Table(connection: 'count_all', name: 'articles')]
final class CountAllArticle extends Record
{
	#[Field]
	public int $id = 0;

	#[Field]
	public int $published = 0;
}

/** @requires extension pdo_sqlite */
final class RecordCountAllTest extends TestCase
{
	public static function setUpBeforeClass(): void
	{
		Connection::set('count_all', ['type' => 'Sqlite', 'file' => ':memory:']);
		$db = Connection::get('count_all');
		$db->exec('CREATE TABLE articles (id INTEGER PRIMARY KEY, published INTEGER)');
		$db->exec('INSERT INTO articles VALUES (1, 1), (2, 0), (3, 1), (4, 0)');
	}

	public function testCountAllWithoutSql(): void
	{
		self::assertSame(4, CountAllArticle::countAll());
		$page = new Paginator(2);
		CountAllArticle::selectAll($page);
		self::assertSame(4, $page->getTotalItems());
	}

	public function testCountAllWithCustomSql(): void
	{
		$sql = 'SELECT count(*) FROM articles WHERE published = 1';
		self::assertSame(2, CountAllArticle::countAll($sql));
	}

	public function testCountAllBindsParameters(): void
	{
		$sql = 'SELECT count(*) FROM articles WHERE id > ?';
		self::assertSame(3, CountAllArticle::countAll($sql, [1]));
		$sql = 'SELECT count(*) FROM articles WHERE id > :id';
		self::assertSame(0, CountAllArticle::countAll($sql, ['id' => 4]));
	}

	public function testSelectAllCountsFilteredRowsBeforePagination(): void
	{
		$page = new Paginator(1, 2);
		$sql = 'SELECT * FROM articles WHERE published = 1';
		$rows = CountAllArticle::selectAll($page, ['id' => 'ASC'], $sql);

		self::assertSame(3, $rows->firstRow()->id);
		self::assertSame(2, $page->getTotalItems());
		self::assertSame(2, $page->getTotalPages());
		self::assertFalse($page->hasNextPage());
	}

	public function testSelectAllCountsGroupsRatherThanSourceRows(): void
	{
		$page = new Paginator(1);
		CountAllArticle::selectAll($page, sql: 'SELECT min(id) AS id FROM articles GROUP BY published');
		self::assertSame(2, $page->getTotalItems());
	}
}
