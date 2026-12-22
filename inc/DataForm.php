<?php
// Purpose        compatibility wrappers delegating row forms to FirebirdWebAdmin\View\DataFormRenderer

use FirebirdWebAdmin\View\DataFormRenderer;

class DataForm
{
    protected $table = '';
    protected $fields = array();
    protected $values = array();
    protected $fk_data = array();
    protected $postfix = '';
    protected $prefix = '';
    protected $job = '';
    protected $condition = '';
    protected $formaction = '';
    protected $headline = '';
    protected $buttons = array();
    protected $checkboxes = array();

    public function __construct($table, $fields, $values, $prefix, $postfix = '')
    {
        $this->table = (string) $table;
        $this->fields = is_array($fields) ? $fields : array();
        $this->values = is_array($values) ? $values : array();
        $this->prefix = (string) $prefix;
        $this->postfix = (string) $postfix;
        if (
            !empty($GLOBALS['s_cust']['enter']['fk_lookup'])
            && isset($GLOBALS['s_cust']['fk_lookups'][$this->table])
            && function_exists('get_fk_lookups_data')
        ) {
            $this->fk_data = get_fk_lookups_data($this->table, $GLOBALS['s_cust']['fk_lookups'][$this->table]);
        }
        $this->formaction = isset($_SERVER['SCRIPT_NAME']) ? (string) $_SERVER['SCRIPT_NAME'] : '/data.php';
    }

    public function renderHtml()
    {
        return DataFormRenderer::render(array(
            'table' => $this->table,
            'fields' => $this->fields,
            'values' => $this->values,
            'fk_data' => $this->fk_data,
            'prefix' => $this->prefix,
            'postfix' => $this->postfix,
            'job' => $this->job,
            'condition' => $this->condition,
            'action_url' => function_exists('url_session') ? url_session($this->formaction, false) : $this->formaction,
            'headline' => $this->headline,
            'buttons' => $this->buttons,
            'checkboxes' => $this->checkboxes,
            'max_width' => defined('DATA_MAXWIDTH') ? DATA_MAXWIDTH : 50,
            'charset' => isset($GLOBALS['s_login']['charset']) ? (string) $GLOBALS['s_login']['charset'] : null,
            'blob_as' => (isset($GLOBALS['s_wt']['blob_as']) && is_array($GLOBALS['s_wt']['blob_as'])) ? $GLOBALS['s_wt']['blob_as'] : array(),
            'dt_strings' => (isset($GLOBALS['dt_strings']) && is_array($GLOBALS['dt_strings'])) ? $GLOBALS['dt_strings'] : array(),
            'sql_strings' => (isset($GLOBALS['sql_strings']) && is_array($GLOBALS['sql_strings'])) ? $GLOBALS['sql_strings'] : array(),
        ));
    }
}

class DataFormEnter extends DataForm
{
    public function __construct($table, $fields, $values)
    {
        global $dt_strings, $button_strings;

        parent::__construct($table, $fields, $values, 'dt_enter');

        $this->job = 'enter';
        $this->headline = ($dt_strings['Table'] ?? 'Table') . ': ' . $this->table;
        $this->buttons = array(
            array('type' => 'submit', 'name' => 'insert', 'value' => $button_strings['Insert'] ?? 'Insert'),
            array('type' => 'reset', 'name' => 'reset', 'value' => $button_strings['Reset'] ?? 'Reset'),
            array('type' => 'submit', 'name' => 'ready', 'value' => $button_strings['Ready'] ?? 'Ready'),
        );
        $this->checkboxes = array(
            array('name' => 'more', 'checked' => !empty($GLOBALS['s_cust']['enter']['another_row']), 'label' => $dt_strings['IARow'] ?? 'Insert another row'),
            array('name' => 'fk_lookup', 'checked' => !empty($GLOBALS['s_cust']['enter']['fk_lookup']), 'label' => $dt_strings['FKLookup'] ?? 'FK lookup'),
        );
    }
}

class DataFormEdit extends DataForm
{
    protected $condition = '';

    public function __construct($table, $fields, $values, $condition, $instance)
    {
        global $dt_strings, $button_strings;

        parent::__construct($table, $fields, $values, 'dt_edit', $instance);

        $this->condition = (string) $condition;
        $this->job = 'edit';
        $this->headline = 'WHERE ' . $this->condition;
        $this->buttons = array(
            array('type' => 'submit', 'name' => 'save', 'value' => $button_strings['Save'] ?? 'Save'),
            array('type' => 'reset', 'name' => 'reset', 'value' => $button_strings['Reset'] ?? 'Reset'),
            array('type' => 'submit', 'name' => 'cancel', 'value' => $button_strings['Cancel'] ?? 'Cancel'),
        );
        $this->checkboxes = array(
            array('name' => 'as_new', 'checked' => !empty($GLOBALS['s_cust']['enter']['as_new']), 'label' => $dt_strings['INRow'] ?? 'Insert as new row'),
            array('name' => 'fk_lookup', 'checked' => !empty($GLOBALS['s_cust']['enter']['fk_lookup']), 'label' => $dt_strings['FKLookup'] ?? 'FK lookup'),
        );
    }
}
