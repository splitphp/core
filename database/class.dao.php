<?php
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////
//                                                                                                                                                                //
//                                                                ** SPLIT PHP FRAMEWORK **                                                                       //
// This file is part of *SPLIT PHP Framework*                                                                                                                     //
//                                                                                                                                                                //
// Why "SPLIT"? Firstly because the word "split" is a reference to micro-services and split systems architecture (of course you can make monoliths with it,       //
// if that's your thing). Furthermore, it is an acronym for these 5 bound concepts which are the bases that this framework leans on, which are: "Simplicity",     //
// "Purity", "Lightness", "Intuitiveness", "Target Minded"                                                                                                        //
//                                                                                                                                                                //
// See more info about it at: https://github.com/gabriel-guelfi/split-php                                                                                         //
//                                                                                                                                                                //
// MIT License                                                                                                                                                    //
//                                                                                                                                                                //
// Copyright (c) 2025 Lightertools Open Source Community                                                                                                          //
//                                                                                                                                                                //
// Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation files (the "Software"), to          //
// deal in the Software without restriction, including without limitation the rights to use, copy, modify, merge, publish, distribute, sublicense, and/or         //
// sell copies of the Software, and to permit persons to whom the Software is furnished to do so, subject to the following conditions:                            //
//                                                                                                                                                                //
// The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.                                 //
//                                                                                                                                                                //
// THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,FITNESS     //
// FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY           //
// WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.     //
//                                                                                                                                                                //
////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

namespace SplitPHP\Database;

use Exception;
use SplitPHP\ObjLoader;
use SplitPHP\ModsManager;

/**
 * Class Dao
 * 
 * This class is responsible to manage operations on the database.
 *
 * @package SplitPHP
 */
class Dao
{
  /**
   * @var Sql $sqlBuilder
   * Stores an instance of the class Sql.
   */
  private $sqlBuilder;

  /**
   * @var SqlParams $sqlParameters
   * Stores an instance of the class SqlParams.
   */
  private $sqlParameters;

  /**
   * @var string $workingTable
   * Stores the name of the current execution's working table.
   */
  private $workingTable;

  /**
   * @var array $filters
   * An array of objects, on which each object contains settings of the filters that wil be applied on the operation.
   */
  private $filters;

  /**
   * @var array $params
   * An array containing the parameters dataset, which will be applied to current operation when not empty.
   */
  private $params;

  /**
   * @var string $globalParamsKey
   * A string which stores the global parameters key.
   */
  private $globalParamsKey;

  /**
   * @var array $persistence
   * Data returned from SELECT queries will be persisted here, so the next time in which the same query will be executed, 
   * it retrieves data direct frm this array, instead of performing a SQL query on the database again.
   */
  private static $persistence = [];

  /**
   * @var object $executionControl
   * This object contains information about the state of multiple nested operations, storing the states and indexes of each nested execution. 
   */
  private $executionControl;

  /**
   * @var array $storedProcedures
   * A list of all database's stored procedures names.
   */
  private array $storedProcedures = [];

  /**
   * @var mixed $storedProcedures
   * The last stored procedure execution result's value.
   */
  private mixed $lastProcResult = null;

  /**
   * @var string|null $dbname
   * The name of the database currently being used.
   */
  private ?string $dbname = null;

  /** 
   * Instantiates this class, loading the required classes, setting the state properties to their initial values and registering a first initial 
   * execution on Dao::executionControl. Returns the instance of this class created this way (constructor).
   * 
   * @return Dao 
   */
  public function __construct()
  {
    if (DB_CONNECT != 'on') throw new Exception("The database connection is turned off. In order to use DAO, turn it on in the configs.");

    require_once CORE_PATH . "/database/" . Database::getRdbmsName() . "/class.dbmetadata.php";
    $this->sqlBuilder = ObjLoader::load(ROOT_PATH . "/core/database/" . Database::getRdbmsName() . "/class.sql.php");
    $this->sqlParameters = ObjLoader::load(ROOT_PATH . "/core/database/" . Database::getRdbmsName() . "/class.sqlparams.php");

    $this->workingTable = null;
    $this->filters = [];
    $this->params = [];

    $this->executionControl = (object) [
      'executionPileHashes' => ['initial_state'],
      'executionStatesSnapshots' => [
        'initial_state' => (object) [
          'workingTable' => $this->workingTable,
          'filters' => $this->filters,
          'params' => $this->params,
          'dbname' => $this->dbname,
        ]
      ]
    ];
  }

  /** 
   * Returns a string representation of this class for printing purposes.
   * 
   * @return string 
   */
  public function __toString(): string
  {
    return "class:" . __CLASS__ . "(Table:{$this->workingTable})";
  }

  /**
   * Magic method to handle calls to undefined methods. If the method name matches a stored procedure,
   * it constructs a CALL statement using the provided parameters.
   *
   * @param string $name       The called method name.
   * @param array  $arguments  The parameters passed.
   * @throws Exception         If the procedure does not exist.
   */
  public function __call(string $name, array $arguments): self
  {
    // Check if the stored procedure exists:
    if (!in_array($name, $this->storedProcedures)) {
      throw new Exception("Stored procedure '{$name}' does not exist.");
    }

    // Argument treatments:
    $arguments = Database::getCnn('main')->escapevar($arguments);

    // Call the procedure on both connections so any temp tables it creates
    // are available to both main (writes) and readonly (SELECTs in find()):
    $sqlObj = $this->sqlBuilder->invokeProcedure($name, $arguments);
    Database::getCnn('main')->runsql($sqlObj);
    $this->lastProcResult = Database::getCnn('readonly')->runsql($sqlObj);

    return $this;
  }

  /**
   * This method outputs the last stored procedure execution's result to a specified variable,
   * so it can be captured by the user.
   *
   * @param mixed $var  The specified variable where the results will be placed on.
   * @return self
   */
  public function outputProcResult(&$var): self
  {
    $var = $this->lastProcResult;
    return $this;
  }

  /** 
   * Updates current execution control with the current state, resets this state, setting Dao::workingTable with the passed $tableName, registers 
   * a new execution on execution control, then returns the instance of the class.
   * 
   * @param string $workingTableName
   * @return self 
   */
  public final function startOperation(string $workingTableName): self
  {
    $this->updateCurrentExecution();

    $this->workingTable = $workingTableName;
    $this->filters = [];
    $this->params = [];
    $this->globalParamsKey = null;
    $this->storedProcedures = Dbmetadata::listProcedures();

    $this->registerNewExecution();

    return $this;
  }

  /** 
   * Inserts the data passed on $dataset as one or multiple new registers on the database, then returns the registered objects, with the newly created primary key added to it. 
   * If $debug were set to true, return the resulting Sqlobj, instead.
   * 
   * @param object|array $dataset
   * @param boolean $debug = false
   * @return object|array
   */
  public final function insert(object|array $dataset, bool $debug = false): object|array
  {
    $outputType = is_array($dataset) && array_is_list($dataset) ? 'array' : 'object';

    if (is_null($this->workingTable)) {
      throw new Exception('Invalid Working Table Name. Dao is not properly set up');
    }

    $dataset = (array) $dataset;

    $sql = $this->sqlBuilder->insert($dataset, $this->workingTable);

    if ($debug)
      return $sql->output(true);

    $this->selectDatabase();
    $res = Database::getCnn('main')->runsql($sql->output(true));
    $this->handleInsertedIds($dataset, $res);

    $this->returnToPreviousExecution();

    return match($outputType){
      'array' => $dataset,
      'object' => $dataset[0]
    };
  }

  private function handleInsertedIds(object|array &$dataset, int $lastInsertedId): void
  {
    $dataset = array_is_list($dataset) ? $dataset : [$dataset];

    $priKey = Dbmetadata::tbPrimaryKey($this->workingTable);

    foreach ($dataset as &$item) {
      $item = (object) $item;

      if ($priKey->autoIncrement) {
        $incrementAmount = Dbmetadata::getAutoIncrementAmount();
        $item->{$priKey->keyname} = $lastInsertedId;
        $lastInsertedId += $incrementAmount;
      }
    }
  }

  /** 
   * Updates registers on the database, with the data passed on $obj, filtered by the filters set on Dao::filters, then 
   * returns the number of affected rows of the operation. If $debug were set to true, return the resulting Sqlobj, instead.
   * 
   * @param object|array $obj
   * @param boolean $debug = false
   * @return integer|Sqlobj
   */
  public final function update($obj, bool $debug = false): int|Sqlobj
  {
    if (is_null($this->workingTable)) {
      throw new Exception('Invalid Working Table Name. Dao is not properly set up');
    }

    $obj = (object) $obj;

    if (!empty($this->params)) {
      $parameterized = $this->sqlParameters->parameterize($this->params);
      $this->filters = $parameterized->filters;
    }

    $sql = $this->sqlBuilder->update($obj, $this->workingTable);
    if (!empty($this->filters))
      $sql->where($this->filters);

    if ($debug)
      return $sql->output(true);

    $this->selectDatabase();
    $res = Database::getCnn('main')->runsql($sql->output(true));

    $this->returnToPreviousExecution();

    return $res;
  }

  /** 
   * Removes registers from the database. The removal is filtered by the filters set on Dao::filters, then 
   * returns the number of affected rows of the operation. If $debug were set to true, return the resulting Sqlobj, instead.
   * 
   * @param boolean $debug = false
   * @return integer|Sqlobj
   */
  public final function delete(bool $debug = false): int|Sqlobj
  {
    if (is_null($this->workingTable)) {
      throw new Exception('Invalid Working Table Name. Dao is not properly set up');
    }

    if (!empty($this->params)) {
      $parameterized = $this->sqlParameters->parameterize($this->params);
      $this->filters = $parameterized->filters;
    }

    $sql = $this->sqlBuilder->delete($this->workingTable);
    if (!empty($this->filters))
      $sql->where($this->filters);

    if ($debug)
      return $sql->output(true);

    $this->selectDatabase();
    $res = Database::getCnn('main')->runsql($sql->output(true));

    $this->returnToPreviousExecution();

    return $res;
  }

  /** 
   * Reads data from the database, executing the command passed on $sql, filtered by the filter set on Dao::filters. If no SQL 
   * is specified, assumes a default. Returns the SQL's resulting data. If $debug were set to true, return the resulting Sqlobj, instead.
   * 
   * @param string $sql = null
   * @param boolean $debug = false
   * @return array|Sqlobj
   */
  public final function find(?string $sql = null, bool $debug = false): array|Sqlobj
  {
    // Check for defined entity:
    if (is_null($this->workingTable)) {
      throw new Exception('Invalid Working Table Name. Dao is not properly set up');
    }

    // If argument is a SQL file path, include it, else treat argument as the SQL itself:
    $path = ROOT_PATH . MAINAPP_PATH . "/sql/" . $sql . ".sql";
    if (is_file($path)) {
      $sql = file_get_contents($path);
    } else {
      $sql = ModsManager::loadSQL($sql);
    }

    $buildWhereClause = false;
    if (empty($sql)) {
      $sql = "SELECT * FROM `" . $this->workingTable . "`";
      $buildWhereClause = true;
    }

    if (!empty($this->params)) {
      $parameterized = $this->sqlParameters->parameterize($this->params, $sql);
      $this->filters = array_merge($parameterized->filters, $this->filters);
      $sql = $parameterized->sql;
      $buildWhereClause = false;
    }

    if ($buildWhereClause) {
      $sqlObj = $this->sqlBuilder
        ->write($sql, $this->workingTable)
        ->where($this->filters)->output(true);
    } else {
      // Sanitize Filter Data and replace values:
      for ($i = 0; $i < count($this->filters); $i++) {
        $f = &$this->filters[$i];

        if ($f->sanitize) {
          $f->value = Database::getCnn('main')->escapevar($f->value);

          if (is_array($f->value)) {
            $regex = "/(?<=^|\h)(\S+)\h+{$f->operator}(?=\h*\?{$f->key}\?)/";

            preg_match($regex, $sql, $matches);
            $fieldName = $matches[1] ?? null;

            $joinedValues = $this->sqlBuilder->listOfValues($f->value, $f->operator, $fieldName ?? $f->key);

            $f->value = $joinedValues->sqlstring;

            if ($joinedValues->listIsEmpty) {
              $sql = preg_replace($regex, '', $sql);
            }
          } elseif (is_string($f->value)) {
            $f->value = "'" . $f->value . "'";
          }
        }

        $sql = str_replace('?' . $f->key . '?', $f->value, $sql);
      }

      // Create SQL input object:
      $sqlObj = $this->sqlBuilder->write($sql, $this->workingTable)->output(true);
    }

    if ($debug)
      return $sqlObj;

    // Run SQL and store its result:
    $sqlHash = md5($sqlObj->sqlstring);

    $this->selectDatabase();
    if (!array_key_exists($sqlHash, self::$persistence))
      self::$persistence[$sqlHash] = Database::getCnn('readonly')->runsql($sqlObj);

    $res = self::$persistence[$sqlHash];

    $this->returnToPreviousExecution();

    return $res;
  }

  /** 
   * Reads data from the database, executing the command passed on $sql, filtered by the filter set on Dao::filters. If no SQL 
   * is specified, assumes a default. Returns the first result from SQL's resulting data or null if results were empty. 
   * If $debug were set to true, returns the resulting Sqlobj, instead.
   * 
   * @param string $sql = null
   * @param boolean $debug = false
   * @return ?object|Sqlobj
   */
  public final function first(?string $sql = null, bool $debug = false): ?object
  {
    $dbData = $this->find($sql, $debug);

    if ($debug) return $dbData;

    if (!empty($dbData)) return $dbData[0];
    else return null;
  }

  /** 
   * Reads data from the database, executing the command passed on $sql, filtered by the filter set on Dao::filters. If no SQL 
   * is specified, assumes a default. Executes the passed callback function, passing each result found as 
   * this callback's argument, then returns this altered results. If $debug were set to true, return the resulting Sqlobj, instead.
   * 
   * @param callable $callback
   * @param string $sql = null
   * @param boolean $debug = false
   * @return array|Sqlobj
   */
  public final function fetch(callable $callback, ?string $sql = null, $debug = false): array|Sqlobj
  {
    // Gets query result:
    $res = $this->find($sql, $debug);

    // Iterates over result, calling callback function for each iteration:
    if (!$debug)
      foreach ($res as &$row)
        if ($callback($row) === false)
          break;

    return $res;
  }

  /** 
   * Stores passed array of parameters into Dao::params. If Dao::params is not empty, when executing a database operation, 
   * it performs automatic parameterization using SqlParams class object.
   * 
   * @param array $params
   * @param string $placeholder = null
   * @return self
   */
  public final function bindParams(array $params, ?string $placeholder = null): self
  {
    $global = is_null($placeholder);
    $this->globalParamsKey = is_null($this->globalParamsKey) ? "key-" . uniqid() : $this->globalParamsKey;
    $placeholder = is_null($placeholder) ? $this->globalParamsKey : $placeholder;

    if (empty($this->params[$placeholder]))
      $this->params[$placeholder] = (object) [
        'global' => $global,
        'paramList' => []
      ];

    foreach ($params as $paramName => $paramVal) {
      $this->params[$placeholder]->paramList[$paramName] = $paramVal;
    }

    return $this;
  }

  /** 
   * Add filter data to DAO filter and returns this class instance.
   * 
   * @param string $key
   * @param boolean $sanitize = true
   * @return self
   */
  public final function filter(string $key, bool $sanitize = true): self
  {
    $filter = (object) [
      'key' => $key,
      'value' => null,
      'joint' => null,
      'operator' => null,
      'sanitize' => $sanitize
    ];
    array_push($this->filters, $filter);

    return $this;
  }

  /** 
   * Add filter data to DAO filter, specifying logical operator to "AND", then returns this class instance.
   * 
   * @param string $key
   * @param boolean $sanitize = true
   * @return Dao 
   */
  public final function and(string $key, bool $sanitize = true): self
  {
    if (count($this->filters) == 0) {
      throw new Exception('You can only call this method after calling filter() first.');
    }
    $filter = (object) [
      'key' => $key,
      'value' => null,
      'joint' => 'AND',
      'operator' => null,
      'sanitize' => $sanitize
    ];

    array_push($this->filters, $filter);

    return $this;
  }

  /** 
   * Add filter data to DAO filter, specifying logical operator to "OR", then returns this class instance.
   * 
   * @param string $key
   * @param boolean $sanitize = true
   * @return self 
   */
  public final function or(string $key, bool $sanitize = true): self
  {
    if (count($this->filters) == 0) {
      throw new Exception('You can only call this method after calling filter() first.');
    }
    $filter = (object) [
      'key' => $key,
      'value' => null,
      'joint' => 'OR',
      'operator' => null,
      'sanitize' => $sanitize
    ];

    array_push($this->filters, $filter);

    return $this;
  }

  /** 
   * Edit the last added DAO filter data, specifying comparison operator to "=" and setting its value based on what it has received in $value.
   * Returns this class instance.
   * 
   * @param mixed $value
   * @return self
   */
  public final function equalsTo($value): self
  {
    $i = count($this->filters);
    if ($i == 0 || !is_null($this->filters[$i - 1]->value)) {
      throw new Exception('This method can only be called right after one of the filtering methods.');
      return false;
    }

    $i--;

    $this->filters[$i]->value = $value;
    $this->filters[$i]->operator = '=';

    return $this;
  }

  /** 
   * Edit the last added DAO filter data, specifying comparison operator to "!=" and setting its value based on what it has received in $value.
   * Returns this class instance.
   * 
   * @param mixed $value
   * @return self 
   */
  public final function differentFrom($value): self
  {
    $i = count($this->filters);
    if ($i == 0 || !is_null($this->filters[$i - 1]->value)) {
      throw new Exception('This method can only be called right after one of the filtering methods.');
      return false;
    }

    $i--;

    $this->filters[$i]->value = $value;
    $this->filters[$i]->operator = '<>';

    return $this;
  }

  /** 
   * Edit the last added DAO filter data, specifying comparison operator to ">" and setting its value based on what it has received in $value.
   * Returns this class instance.
   * 
   * @param mixed $value
   * @return self 
   */
  public final function biggerThan($value): self
  {
    $i = count($this->filters);
    if ($i == 0 || !is_null($this->filters[$i - 1]->value)) {
      throw new Exception('This method can only be called right after one of the filtering methods.');
      return false;
    }

    $i--;

    $this->filters[$i]->value = $value;
    $this->filters[$i]->operator = '>';

    return $this;
  }

  /** 
   * Edit the last added DAO filter data, specifying comparison operator to "<" and setting its value based on what it has received in $value.
   * Returns this class instance.
   * 
   * @param mixed $value
   * @return self
   */
  public final function lessThan($value): self
  {
    $i = count($this->filters);
    if ($i == 0 || !is_null($this->filters[$i - 1]->value)) {
      throw new Exception('This method can only be called right after one of the filtering methods.');
      return false;
    }

    $i--;

    $this->filters[$i]->value = $value;
    $this->filters[$i]->operator = '<';

    return $this;
  }

  /** 
   * Edit the last added DAO filter data, specifying comparison operator to ">=" and setting its value based on what it has received in $value.
   * Returns this class instance.
   * 
   * @param mixed $value
   * @return self
   */
  public final function biggerOrEqualsTo($value): self
  {
    $i = count($this->filters);
    if ($i == 0 || !is_null($this->filters[$i - 1]->value)) {
      throw new Exception('This method can only be called right after one of the filtering methods.');
      return false;
    }

    $i--;

    $this->filters[$i]->value = $value;
    $this->filters[$i]->operator = '>=';

    return $this;
  }

  /** 
   * Edit the last added DAO filter data, specifying comparison operator to "<=" and setting its value based on what it has received in $value.
   * Returns this class instance.
   * 
   * @param mixed $value
   * @return self
   */
  public final function lesserOrEqualsTo($value): self
  {
    $i = count($this->filters);
    if ($i == 0 || !is_null($this->filters[$i - 1]->value)) {
      throw new Exception('This method can only be called right after one of the filtering methods.');
      return false;
    }

    $i--;

    $this->filters[$i]->value = $value;
    $this->filters[$i]->operator = '<=';

    return $this;
  }

  /** 
   * Edit the last added DAO filter data, specifying comparison operator to "LIKE" and setting its value based on what it has received in $value.
   * Returns this class instance.
   * 
   * @param mixed $value
   * @return self
   */
  public final function likeOf($value): self
  {
    $i = count($this->filters);
    if ($i == 0 || !is_null($this->filters[$i - 1]->value)) {
      throw new Exception('This method can only be called right after one of the filtering methods.');
      return false;
    }

    $i--;

    $this->filters[$i]->value = $value;
    $this->filters[$i]->operator = 'LIKE';

    return $this;
  }

  /**
   * Edit the last added DAO filter data, specifying comparison operator to "IN" and setting its value based on what it has received in $value.
   * Returns this class instance.
   *
   * @param array $value
   * @return self
   */
  public function in(array $value): self
  {
    $i = count($this->filters);
    if ($i == 0 || !is_null($this->filters[$i - 1]->value)) {
      throw new Exception('This method can only be called right after one of the filtering methods.');
      return false;
    }

    $i--;

    $this->filters[$i]->value = $value;
    $this->filters[$i]->operator = 'IN';

    return $this;
  }

  /**
   * Edit the last added DAO filter data, specifying comparison operator to "NOT IN" and setting its value based on what it has received in $value.
   * Returns this class instance.
   *
   * @param array $value
   * @return self
   */
  public function notIn(array $value): self
  {
    $i = count($this->filters);
    if ($i == 0 || !is_null($this->filters[$i - 1]->value)) {
      throw new Exception('This method can only be called right after one of the filtering methods.');
      return false;
    }

    $i--;

    $this->filters[$i]->value = $value;
    $this->filters[$i]->operator = 'NOT IN';

    return $this;
  }

  /** 
   * Returns all filters set on Dao until the moment.
   * 
   * @return array 
   */
  public final function getFilters(): array
  {
    return $this->filters;
  }

  /** 
   * Force current transactional database operation to commit manually, then starts a new transaction to continue the runtime.
   * 
   * @return void 
   */
  public static final function dbCommitChanges(): void
  {
    if (DB_CONNECT == "on" && DB_TRANSACTIONAL == "on") {
      Database::getCnn('main')->commitTransaction();
      Database::getCnn('main')->startTransaction();
    }
  }

  /** 
   * Clears current data persistence
   * 
   * @return void 
   */
  public static final function clearPersistence(): void
  {
    self::$persistence = [];
  }

  /** 
   * Commits manually the current transaction, start a new one, then clears data persistence.
   * 
   * @return void 
   */
  public static final function flush(): void
  {
    self::dbCommitChanges();
    self::clearPersistence();
  }

  /** 
   * Selects the database to be used by all the operations, then clears persistence.
   * 
   * @return void 
   * @throws Exception
   */
  private function selectDatabase(): void
  {
    if (DB_CONNECT != 'on') throw new Exception("The database connection is turned off. In order to use DAO, turn it on in the configs.");

    if ($this->dbname == Database::getName()) {
      // If the database is already selected, do nothing:
      return;
    }

    // Register the selected database name:
    $this->dbname = Database::getName();

    // Clears persistence:
    self::clearPersistence();
  }

  /** 
   * Updates the current execution control, with the current state of the class instance.
   * 
   * @return void 
   */
  private function updateCurrentExecution(): void
  {
    $currentExecutionHash = $this->executionControl->executionPileHashes[0];

    $this->executionControl->executionStatesSnapshots[$currentExecutionHash] = (object) [
      'workingTable' => $this->workingTable,
      'filters' => $this->filters,
      'params' => $this->params,
      'dbname' => $this->dbname,
      'storedProcedures' => $this->storedProcedures,
      'lastProcResult' => $this->lastProcResult,
      'globalParamsKey' => $this->globalParamsKey
    ];
  }

  /** 
   * Registers a new execution control, with the current state of the class instance.
   * 
   * @return void 
   */
  private function registerNewExecution(): void
  {
    $newExecutionHash = 'daoexc-' . uniqid();

    array_unshift($this->executionControl->executionPileHashes, $newExecutionHash);

    $this->executionControl->executionStatesSnapshots[$newExecutionHash] = (object) [
      'workingTable' => $this->workingTable,
      'filters' => $this->filters,
      'params' => $this->params,
      'dbname' => $this->dbname,
      'storedProcedures' => $this->storedProcedures,
      'lastProcResult' => $this->lastProcResult,
      'globalParamsKey' => $this->globalParamsKey
    ];
  }

  /** 
   * Removes the current execution control from the pile and restores this class instance's state with the 
   * information stored in the previous execution control in line.
   * 
   * @return void 
   */
  private function returnToPreviousExecution(): void
  {
    // 1. Unset the first hash in executionPileHashes array and its respective execution state snapshot:
    unset($this->executionControl->executionStatesSnapshots[$this->executionControl->executionPileHashes[0]]);
    array_shift($this->executionControl->executionPileHashes);

    // 2. Restore the Dao's working table and filters with the data in the snapshot,
    // identified by the remaining first element of the executionPileHashes array:
    $remainingHash = $this->executionControl->executionPileHashes[0];
    $this->workingTable = $this->executionControl->executionStatesSnapshots[$remainingHash]->workingTable;
    $this->filters = $this->executionControl->executionStatesSnapshots[$remainingHash]->filters;
    $this->params = $this->executionControl->executionStatesSnapshots[$remainingHash]->params;
    $this->dbname = $this->executionControl->executionStatesSnapshots[$remainingHash]->dbname;
    $this->storedProcedures = $this->executionControl->executionStatesSnapshots[$remainingHash]->storedProcedures;
    $this->lastProcResult = $this->executionControl->executionStatesSnapshots[$remainingHash]->lastProcResult;
    $this->globalParamsKey = $this->executionControl->executionStatesSnapshots[$remainingHash]->globalParamsKey;
  }
}
