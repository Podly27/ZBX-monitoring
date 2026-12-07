<?php
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){throw new ErrorException($s,0,$n,$f,$l);});
define('ITEM_VALUE_TYPE_FLOAT',0);define('ITEM_VALUE_TYPE_UINT64',3);
class CColHeader {function __construct($s){} function setColSpan($s){return $this;}}
class CSpan {public $text,$class='',$style='';function __construct($s){$this->text=$s;}function addClass($s){$this->class.=' '.$s;return $this;}function addStyle($s){$this->style=$s;return $this;}function setTitle($s){return $this;}}
class CTableInfo {public $rows=[];function setHeader($x){return $this;}public $classes=[];function addRow($x,$class=null){$this->rows[]=$x;$this->classes[]=$class;}}
class CWidgetView {public static $table;function __construct($x){}function addItem($x){self::$table=$x;}function show(){}}
$data=['message'=>'','trigger_mode'=>0,'inactive_mode'=>0,'inactive_rows'=>['b'=>true],'columns'=>[['label'=>'Stav','type'=>'trigger','min'=>'','max'=>'']],'rows'=>[
 'a'=>[['lastclock'=>1,'lastvalue'=>'-60','trigger'=>['value'=>'0','priority'=>'2','description'=>'OK']]],
 'b'=>[['lastclock'=>1,'lastvalue'=>'-80','trigger'=>['value'=>'1','priority'=>'4','description'=>'Weak']]],
 'c'=>[['lastclock'=>1,'lastvalue'=>'-90']]
]];
require __DIR__.'/../views/widget.view.php';
$rows=CWidgetView::$table->rows;
if ($rows[0][1]->text!=='OK' || strpos($rows[0][1]->class,'lld-trigger-ok')===false) throw new Exception('OK is not green');
if (strpos($rows[1][1]->style,'#E97659')===false) throw new Exception('High severity colour incorrect');
if ($rows[2][1]!=='—') throw new Exception('Missing trigger must not be OK');
if (CWidgetView::$table->classes!==[null,'lld-row-inactive',null]) throw new Exception('Inactive row styling incorrect');
echo "Trigger rendering tests passed\n";
