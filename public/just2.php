<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>jQuery QueryBuilder</title>
<!--[if lt IE 9]>
    <script src="https://oss.maxcdn.com/libs/html5shiv/3.7.0/html5shiv.js"></script>
    <script src="https://oss.maxcdn.com/libs/respond.js/1.4.2/respond.min.js"></script>
  <![endif]-->
<link href="https://netdna.bootstrapcdn.com/bootstrap/3.3.1/css/bootstrap.min.css" rel="stylesheet">
<link href="http://mistic100.github.io/jQuery-QueryBuilder/assets/css/docs.min.css" rel="stylesheet">
<link href="http://mistic100.github.io/jQuery-QueryBuilder/assets/css/style.css" rel="stylesheet">
<style>
    #content {
      background:#0074d9;
      background:linear-gradient(135deg, #0074d9, #001f3f);
    }
  </style>
<script src="https://code.jquery.com/jquery-1.11.2.min.js"></script>
<script src="https://netdna.bootstrapcdn.com/bootstrap/3.3.1/js/bootstrap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootbox.js/4.3.0/bootbox.min.js"></script>
<script src="http://mistic100.github.io/jQuery-QueryBuilder/assets/js/docs.min.js"></script>
</head>
<body>
<!-- Main navigation
  =========================================== -->
<!-- Header
  =========================================== -->
<div class="container bs-docs-container">
  <div class="row">
    <!-- Content
      =========================================== -->
    <div class="col-md-9" role="main">
      <section class="bs-docs-section clearfix">
        <h1 id="plugins" class="page-header"> Plugins </h1>
        <p>This demo uses all <a href="http://mistic100.github.io/jQuery-QueryBuilder/plugins.html">plugins</a> with their default configuration.</p>
        <div class="col-md-12 col-lg-10 col-lg-offset-1">
          <div id="builder-basic"></div>
          <div class="btn-group">
            <button class="btn btn-warning reset" data-target="plugins">Reset</button>
            <button class="btn btn-success set-json" data-target="plugins">Set rules</button>
            <button class="btn btn-primary parse-json" data-target="plugins">Get rules</button>
          </div>
        </div>
      </section>
	  
<section class="bs-docs-section clearfix">
  <h1 id="import_export" class="page-header">
    Import/Export
  </h1>

  <p>This demo shows how SQL and MongoDB import/export features are working.</p>
  
  <a href="http://mistic100.github.io/jQuery-QueryBuilder/assets/demo-import-export.js" class="btn btn-default"><b>&lt;/&gt;</b> See source</a>

  <div class="col-md-12 col-lg-10 col-lg-offset-1">
  <input type="text" name="txtsql" id="txtsql" />
    <div id="builder-import_export"></div>

    <div class="btn-group">
      <button class="btn btn-warning reset" data-target="import_export">Reset</button>
    </div>
    
    <div class="btn-group">
      <button class="btn btn-success set-sql" data-target="import_export">Set rules from SQL</button>
      <button class="btn btn-success set-mongo" data-target="import_export">Set rules from MongoDB</button>
    </div>

    <div class="btn-group">
      <button class="btn btn-primary parse-sqlx" data-target="import_export" data-stmt="false">SQL</button>
      <button class="btn btn-primary parse-sql" data-target="import_export" data-stmt="question_mark">SQL statement (?)</button>
      <button class="btn btn-primary parse-sql" data-target="import_export" data-stmt="named">SQL statement (named)</button>
      <button class="btn btn-primary parse-mongo" data-target="import_export">MongoDB</button>
    </div>
  </div>
</section>
      <link href="./assets/js/query-builder/query-builder.default.min.css" rel="stylesheet">
<!--
      <link href="http://mistic100.github.io/jQuery-QueryBuilder/dist/bootstrap-datepicker/dist/css/bootstrap-datepicker3.min.css" rel="stylesheet">
      <link href="http://mistic100.github.io/jQuery-QueryBuilder/dist/seiyria-bootstrap-slider/dist/css/bootstrap-slider.min.css" rel="stylesheet">
      <link href="http://mistic100.github.io/jQuery-QueryBuilder/dist/selectize/dist/css/selectize.default.css" rel="stylesheet">
      <link href="http://mistic100.github.io/jQuery-QueryBuilder/dist/bootstrap-select/dist/css/bootstrap-select.min.css" rel="stylesheet">
      <link href="http://mistic100.github.io/jQuery-QueryBuilder/dist/awesome-bootstrap-checkbox/awesome-bootstrap-checkbox.css" rel="stylesheet">
      <link href="http://mistic100.github.io/jQuery-QueryBuilder/dist/jQuery-QueryBuilder/dist/css/query-builder.default.min.css" rel="stylesheet">
      <script src="http://mistic100.github.io/jQuery-QueryBuilder/dist/momentjs/min/moment.min.js"></script>
      <script src="http://mistic100.github.io/jQuery-QueryBuilder/dist/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js"></script>
      <script src="http://mistic100.github.io/jQuery-QueryBuilder/dist/seiyria-bootstrap-slider/dist/bootstrap-slider.min.js"></script>
      <script src="http://mistic100.github.io/jQuery-QueryBuilder/dist/selectize/dist/js/standalone/selectize.min.js"></script>
      <script src="http://mistic100.github.io/jQuery-QueryBuilder/dist/bootstrap-select/dist/js/bootstrap-select.min.js"></script -->
      <script src="./assets/js/query-builder/sql-parser.js"></script>
      <!-- scr ipt>var baseurl = 'http://mistic100.github.io/jQuery-QueryBuilder';</scr ipt -->
      <script src="./assets/js/query-builder/query-builder.standalone.min.js"></script>
      <script type="text/javascript">
var sql_import_export = 'name LIKE "%John%" AND (category = 2 OR in_stock = 1)';

var mongo_import_export = {
  "$and": [{
    "price": { "$lt": 10.25 }
  }, {
    "$or": [{
      "category": 2
    }, {
      "category": 1
    }]
  }]
}

$('#builder-import_export').queryBuilder({
//  plugins: ['bt-tooltip-errors'],
  
  filters: [{
    id: 'name',
    label: 'Name',
    type: 'string'
  }, {
    id: 'category',
    label: 'Category',
    type: 'integer',
    input: 'select',
    values: {
      1: 'Books',
      2: 'Movies',
      3: 'Music',
      4: 'Tools',
      5: 'Goodies',
      6: 'Clothes'
    },
    operators: ['equal', 'not_equal', 'in', 'not_in', 'is_null', 'is_not_null']
  }, {
    id: 'in_stock',
    label: 'In stock',
    type: 'integer',
    input: 'radio',
    values: {
      1: 'Yes',
      0: 'No'
    },
    operators: ['equal']
  }, {
    id: 'price',
    label: 'Price',
    type: 'double',
    validation: {
      min: 0,
      step: 0.01
    }
  }, {
    id: 'id',
    label: 'Identifier',
    type: 'string',
    placeholder: '____-____-____',
    operators: ['equal', 'not_equal'],
    validation: {
      format: /^.{4}-.{4}-.{4}$/
    }
  }]
});

$('#btn-reset').on('click', function() {
  $('#builder-import_export').queryBuilder('reset');
});

$('#btn-set-sql').on('click', function() {
  $('#builder-import_export').queryBuilder('setRulesFromSQL', sql_import_export);
});

$('#btn-set-mongo').on('click', function() {
  $('#builder-import_export').queryBuilder('setRulesFromMongo', mongo_import_export);
});

$('#btn-get-sql').on('click', function() {
  var result = $('#builder-import_export').queryBuilder('getSQL', 'question_mark');
  
  if (result.sql.length) {
    alert(result.sql + '\n\n' + JSON.stringify(result.params, null, 2));
  }
});

$('#btn-get-mongo').on('click', function() {
  var result = $('#builder-import_export').queryBuilder('getMongo');
  
  if (!$.isEmptyObject(result)) {
    alert(JSON.stringify(result, null, 2));
  }
});

$('.set-json').on('click', function() {
  var target = $(this).data('target');
  var rules = window['rules_'+target];
  
  $('#builder-'+target).queryBuilder('setRules', rules);
});

$('.set-sql').on('click', function() {
  var target = $(this).data('target');
  var sql = window['sql_'+target];
  
  $('#builder-'+target).queryBuilder('setRulesFromSQL', sql);
});

$('.parse-sqlx').on('click', function() {
  var target = $(this).data('target');
  var result = $('#builder-'+target).queryBuilder('getSQL', $(this).data('stmt'));
  
  if (result.sql.length) {
  $('#txtsql').val(result.sql + (result.params ? JSON.stringify(result.params, null, 2) : ''));
  
    bootbox.alert({
      title: $(this).text(),
      message: '<pre class="code-popup">' + result.sql + (result.params ? '\n\n' + JSON.stringify(result.params, null, 2) : '') + '</pre>'
    });
  }
});

	  </script>
      <script src="./assets/js/query-builder/demo-plugins.js"></script>
      <!-- scr ipt src="./assets/js/query-builder/demo.js"></scri pt -->
      <style>
.code-popup { max-height:500px; }
</style>
    </div>
    <!-- Page navigation
      =========================================== -->
  </div>
</div>
</body>
</html>
