<?php
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){throw new ErrorException($s,0,$n,$f,$l);});
define('ITEM_VALUE_TYPE_FLOAT',0);define('ITEM_VALUE_TYPE_UINT64',3);define('ZBX_STYLE_NOWRAP','nowrap');
class CColHeader {public $span=1;function __construct($s){} function setColSpan($v){$this->span=$v;return $this;}}
class CCol {public $value,$attrs=[],$span=1;function __construct($v=null){$this->value=$v;}function setColSpan($v){$this->span=$v;return $this;}function addStyle($v){return $this;}function setAttribute($k,$v){$this->attrs[$k]=$v;return $this;}}
class CDiv {public $value;function __construct($s=null){$this->value=$s;}function addClass($s){return $this;}}
class CBarGauge {public $value,$attrs=[],$thresholds=[];function setValue($v){$this->value=$v;return $this;}function setAttribute($k,$v){$this->attrs[$k]=$v;return $this;}function addClass($s){return $this;}function addThreshold($v,$c){$this->thresholds[]=[$v,$c];return $this;}}
class CTableInfo {public $rows=[],$header=[];function setHeader($x){$this->header=$x;return $this;}function addRow($x){$this->rows[]=$x;}}
class CWidgetView {public static $table;function __construct($x){}function addItem($x){self::$table=$x;}function show(){}}
$column=['label'=>'CPU','type'=>'item','display'=>2,'aggregate'=>0,'decimals'=>2,'min'=>'0','max'=>'100','color'=>'00AA00','thresholds'=>[['value'=>50,'color'=>'FFFF00'],['value'=>80,'color'=>'FF0000']]];
$item=['lastclock'=>1,'lastvalue'=>'12.48','value_type'=>0,'units'=>'%'];
$data=['message'=>'','trigger_mode'=>0,'columns'=>[$column], 'rows'=>['a'=>[$item],'b'=>[null]]];
require __DIR__.'/../views/widget.view.php';
$table=CWidgetView::$table;$gauge=$table->rows[0][1]->value;
if ($table->header[1]->span!==2) throw new Exception('Gauge header must span two cells');
if (!($gauge instanceof CBarGauge) || isset($gauge->attrs['solid'])) throw new Exception('Expected segmented native gauge');
if ($gauge->value!=='12.48' || $gauge->attrs['min']!==0.0 || $gauge->attrs['max']!==100.0 || $gauge->attrs['fill']!=='#00AA00') throw new Exception('Incorrect gauge range or base color');
if ($gauge->thresholds!==[[50,'#FFFF00'],[80,'#FF0000']]) throw new Exception('Incorrect threshold bands');
if ($table->rows[0][2]->value->value!=='12.48 %') throw new Exception('Value must be next to gauge');
if ($table->rows[1][1]->span!==2) throw new Exception('Missing values must span both gauge cells');
$column['display']=1;$data['columns']=[$column];$data['rows']=['a'=>[['lastclock'=>1,'lastvalue'=>'12.48','value_type'=>0,'units'=>'%']]];
require __DIR__.'/../views/widget.view.php';
if (CWidgetView::$table->rows[0][1]->value->attrs['solid']!==1) throw new Exception('Bar must use native solid mode');
echo "Gauge rendering tests passed\n";
