<?php

/**
 * The few Joomla classes the broken link tests reach, so they run without a Joomla install.
 * Each stub only does what those tests need.
 */

namespace Joomla\CMS\Application {
    interface CMSApplicationInterface {}
}

namespace Joomla\Database {
    interface DatabaseInterface {}

    interface QueryInterface {}
}

namespace Joomla\Input {
    class Input
    {
        public InputSource $get;

        public InputSource $post;

        /**
         * @param  array<string, mixed>  $post
         */
        public function __construct(array $post = [])
        {
            $this->get = new InputSource([]);
            $this->post = new InputSource($post);
        }

        public function getMethod(): string
        {
            return 'POST';
        }
    }

    class InputSource
    {
        /**
         * @param  array<string, mixed>  $values
         */
        public function __construct(private array $values) {}

        /**
         * @param  mixed  $default
         * @return mixed
         */
        public function get(string $name, $default = null, string $filter = 'cmd')
        {
            return $this->values[$name] ?? $default;
        }

        public function getInt(string $name, int $default = 0): int
        {
            return (int) ($this->values[$name] ?? $default);
        }
    }
}

namespace Joomla\CMS\User {
    class User
    {
        public int $id = 0;

        /** @var list<string> "action asset" pairs this user is allowed. */
        public array $allowed = [];

        public function authorise(string $action, string $asset): bool
        {
            return in_array($action.' '.$asset, $this->allowed, true);
        }
    }
}

namespace Joomla\CMS\Uri {
    class Uri
    {
        public static function root(bool $pathOnly = false): string
        {
            return $pathOnly ? '' : 'https://example.com/';
        }
    }
}

namespace Joomla\CMS\HTML {
    class HTMLHelper
    {
        public static function _(string $key): string
        {
            return '<input type="hidden" name="token" value="1" />';
        }
    }
}

namespace Joomla\CMS\Plugin {
    class PluginHelper
    {
        public static function importPlugin(string $type): bool
        {
            return true;
        }
    }
}

namespace Joomla\CMS\Table {
    abstract class FakeTable
    {
        /** @var array<string, array<int, array<string, mixed>>> rows by table class, then id */
        public static array $rows = [];

        /** @var list<string> "class id" of every row that was saved */
        public static array $stored = [];

        public int $id = 0;

        public int $checked_out = 0;

        public function __construct(mixed $db) {}

        public function load(int $id): bool
        {
            $row = self::$rows[static::class][$id] ?? null;
            if ($row === null) {
                return false;
            }

            foreach (['id' => $id] + $row as $column => $value) {
                $this->{$column} = $value;
            }

            return true;
        }

        public function store(): bool
        {
            self::$stored[] = static::class.' '.$this->id;

            return true;
        }
    }

    class Content extends FakeTable
    {
        public int $created_by = 0;

        public string $introtext = '';

        public string $fulltext = '';
    }

    class Module extends FakeTable
    {
        public string $module = 'mod_custom';

        public string $content = '';
    }
}

namespace Joomla\CMS {
    use Joomla\CMS\Application\CMSApplicationInterface;
    use Joomla\CMS\User\User;
    use Joomla\Database\DatabaseInterface;
    use Joomla\Database\QueryInterface;
    use Joomla\Input\Input;
    use RuntimeException;

    class Factory
    {
        public static ?FakeApplication $application = null;

        public static ?FakeDatabase $database = null;

        public static function getApplication(): FakeApplication
        {
            return self::$application ??= new FakeApplication();
        }

        public static function getContainer(): FakeContainer
        {
            return new FakeContainer();
        }
    }

    class FakeContainer
    {
        public function get(string $id): mixed
        {
            if ($id !== DatabaseInterface::class) {
                throw new RuntimeException('No '.$id.' in the test container.');
            }

            return Factory::$database ??= new FakeDatabase();
        }
    }

    class FakeApplication implements CMSApplicationInterface
    {
        public User $user;

        public Input $input;

        public function __construct()
        {
            $this->user = new User();
            $this->input = new Input();
        }

        public function getIdentity(): User
        {
            return $this->user;
        }

        public function getInput(): Input
        {
            return $this->input;
        }

        public function redirect(string $url): void
        {
            throw new FakeRedirect($url);
        }
    }

    class FakeRedirect extends RuntimeException {}

    /**
     * Answers a content search with every row of the table the query reads from.
     */
    class FakeDatabase implements DatabaseInterface
    {
        /** @var array<string, list<object>> rows by table name */
        public array $tables = [];

        private string $from = '';

        public function createQuery(): FakeQuery
        {
            return new FakeQuery();
        }

        public function quoteName(mixed $name): mixed
        {
            return $name;
        }

        public function quote(string $text, bool $escape = true): string
        {
            return "'".$text."'";
        }

        public function escape(string $text, bool $extra = false): string
        {
            return $text;
        }

        public function setQuery(FakeQuery $query): self
        {
            $this->from = $query->from;

            return $this;
        }

        /**
         * @return list<object>
         */
        public function loadObjectList(): array
        {
            return $this->tables[$this->from] ?? [];
        }
    }

    class FakeQuery implements QueryInterface
    {
        public string $from = '';

        public function select(mixed $columns): self
        {
            return $this;
        }

        public function from(string $table): self
        {
            $this->from = $table;

            return $this;
        }

        public function where(string $condition): self
        {
            return $this;
        }

        public function setLimit(int $limit): self
        {
            return $this;
        }
    }
}
