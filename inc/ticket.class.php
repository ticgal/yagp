<?php

/**
 * -------------------------------------------------------------------------
 * YAGP plugin for GLPI
 * Copyright (C) 2019-2026 by the TICgal Team.
 * https://tic.gal/en/project/yagp-yet-another-glpi-plugin/
 * -------------------------------------------------------------------------
 * LICENSE
 * This file is part of the YAGP plugin.
 * YAGP plugin is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 * YAGP plugin is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 * You should have received a copy of the GNU General Public License
 * along with YAGP. If not, see <http://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 * @package   yagp
 * @author    the TICGAL team
 * @copyright Copyright (c) 2026 TICGAL team
 * @license   AGPL License 3.0 or (at your option) any later version
 *            http://www.gnu.org/licenses/agpl-3.0-standalone.html
 * @link      https://www.tic.gal
 * @since     2019
 * -------------------------------------------------------------------------
 */

// phpcs:ignore PSR1.Classes.ClassDeclaration.MissingNamespace
class PluginYagpTicket extends CommonDBTM
{
    public static $rightname = 'ticket';

    /**
     * Set only while the "changeDate" automatic action updates the opening date itself.
     * A static property, so it cannot be set from request data.
     *
     * @var bool
     */
    private static $opening_date_update_allowed = false;

    /**
     * Rows are only written by the plugin hooks (add() does not check rights).
     * Refuse web writes, e.g. through core's generic plugins/yagp/front/ticket.form.php.
     *
     * {@inheritdoc}
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * {@inheritdoc}
     */
    public static function canUpdate(): bool
    {
        return false;
    }

    /**
     * {@inheritdoc}
     */
    public static function canDelete(): bool
    {
        return false;
    }

    /**
     * {@inheritdoc}
     */
    public static function canPurge(): bool
    {
        return false;
    }

    /**
     * @param string $name
     *
     * @return array
     */
    public static function cronInfo(string $name): array
    {
        switch ($name) {
            case 'pluginyagpticketsatisfaction':
                return ['description' => __('Expired satisfaction removal', 'yagp')];
        }

        return [];
    }

    /**
     * @param CronTask $task
     *
     * @return int
     */
    public static function cronPluginYagpTicketSatisfaction(CronTask $task): int
    {
        /** @var \DBmysql $DB */
        global $DB;

        $tot = 0;

        $iterator = $DB->request([
            'FROM' => TicketSatisfaction::getTable(),
            'WHERE' => [
                'date_answered' => null,
            ],
        ]);
        foreach ($iterator as $data) {
            $ticket = new Ticket();
            if (!$ticket->getFromDB($data['tickets_id'])) {
                continue;
            }

            // Resolved through inquest_config, as core does (CommonITILSatisfaction),
            // so inherited entity settings are honoured.
            $duration = (int) Entity::getUsedConfig(
                'inquest_config',
                $ticket->fields['entities_id'],
                'inquest_duration',
            );
            // 0 means "no time limit" in core: such surveys never expire.
            if ($duration === 0) {
                continue;
            }
            if ((time() - strtotime($data['date_begin'])) > $duration * DAY_TIMESTAMP) {
                $DB->update(TicketSatisfaction::getTable(), [
                    'date_answered' => date('Y-m-d H:i:s'),
                ], [
                    'id' => $data['id'],
                ]);
                $task->log(__("Satisfaction expired for ticket", 'yagp') . ' ' . $ticket->fields['id']);
                $tot++;
            }
        }

        $task->setVolume($tot);
        return ($tot > 0 ? 1 : 0);
    }

    /**
     * {@inheritdoc}
     */
    public static function getSpecificValueToDisplay($field, $values, array $options = []): string
    {
        if (!is_array($values)) {
            $values = [$field => $values];
        }
        switch ($field) {
            case 'is_recategorized':
                $ticket = new Ticket();
                $ticket->getFromDB($options["raw_data"]["id"]);

                $ticket_cat = new self();
                $ticket_cat->getFromDBByCrit(["tickets_id" => $options["raw_data"]["id"]]);
                if (empty($ticket_cat->fields)) {
                    return __("No");
                }
                return __("Yes");
            case 'plugin_yagp_itilcategories_id':
                $ticket = new Ticket();
                $ticket->getFromDB($options["raw_data"]["id"]);
                $ticket_cat = new self();
                $ticket_cat->getFromDBByCrit(["tickets_id" => $options["raw_data"]["id"]]);
                if (!empty($ticket_cat->fields)) {
                    if ($ticket_cat->fields["plugin_yagp_itilcategories_id"] == 0) {
                        return " ";
                    } else {
                        $cat = new ITILCategory();
                        $cat->getFromDB($ticket_cat->fields["plugin_yagp_itilcategories_id"]);
                        if (!empty($ticket_cat->fields)) {
                            return htmlescape((string) $cat->fields["completename"]);
                        }
                    }
                }
                break;
        }

        return parent::getSpecificValueToDisplay($field, $values, $options);
    }

    /**
     * {@inheritdoc}
     */
    public static function getSpecificValueToSelect($field, $name = '', $values = '', array $options = []): string
    {
        /** @var \DBmysql $DB */
        global $DB;

        if (!is_array($values)) {
            $values = [$field => $values];
        }

        switch ($field) {
            case 'is_recategorized':
                $values = [
                    0 => __("No"),
                    1 => __("Yes"),
                ];

                return (string) Dropdown::showFromArray($name, $values, $options);
            case 'plugin_yagp_itilcategories_id':
                $query = [
                    "SELECT"    => "plugin_yagp_itilcategories_id",
                    "DISTINCT"  => true,
                    "FROM"      => PluginYagpTicket::getTable(),
                    "INNER JOIN" => [
                        Ticket::getTable() => [
                            'ON' => [
                                PluginYagpTicket::getTable() => 'tickets_id',
                                Ticket::getTable()           => 'id',
                            ],
                        ],
                    ],
                    "WHERE"     => getEntitiesRestrictCriteria(Ticket::getTable()),
                    "GROUPBY"   => 'plugin_yagp_itilcategories_id',
                ];

                $values = [];
                foreach ($DB->request($query) as $row) {
                    $cat = new ITILCategory();
                    $cat->getFromDB($row["plugin_yagp_itilcategories_id"]);
                    if ($row["plugin_yagp_itilcategories_id"] !== 0) {
                        $values[$row["plugin_yagp_itilcategories_id"]] = $cat->fields["completename"];
                    }
                }
                $values[0] = __("without");
                return (string) Dropdown::showFromArray($name, $values, $options);
        }

        return parent::getSpecificValueToSelect($field, $name, $values, $options);
    }

    /**
     * Encode a value as a JavaScript string literal safe inside an inline <script>.
     *
     * @param string $value
     * @return string
     */
    private static function jsString(string $value): string
    {
        return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * postItemForm
     *
     * @param  array $params
     * @return void
     */
    public static function postItemForm(array $params = []): void
    {
        $item = $params['item'];
        if (!is_array($item) && $item->getType() == Ticket::getType()) {
            $date = ($item->getID()) ? $item->fields['date'] : '';
            $date_js = self::jsString((string) $date);
            $script = <<<JAVASCRIPT
$(document).ready(function() {
    $("input[name='date']").parent().parent().text({$date_js});
});
JAVASCRIPT;
            if ($date != null) {
                echo Html::scriptBlock($script);
            }
        }
    }

    /**
     * preAddTicket
     *
     * @param  Ticket $ticket
     * @return Ticket
     */
    public static function preAddTicket(Ticket $ticket): Ticket
    {
        $config = PluginYagpConfig::getInstance();
        // allow white spaces after and before the email
        $emailpattern = "\s*\w+([-+.']\w+)*@\w+([-.]\w+)*\.\w+([-.]\w+)*\s*";
        $label = preg_quote((string) $config->fields['requestlabel'], '/');
        $pattern = "/" . $label . $emailpattern . $label . "/i";

        if (isset($ticket->input['_message'])) {
            $mail = $ticket->input['_message'];
            // Only the mail collector produces a Message object. Any other
            // creation path could forge _message and re-run the collector
            // rules (including entity assignment).
            if (!($mail instanceof \Laminas\Mail\Storage\Message)) {
                return $ticket;
            }
            $content = $mail->getContent();
            if (mb_detect_encoding($content) == 'ASCII') {
                $content = quoted_printable_decode($content);
            }
            // check if $content is a string in base64
            if (base64_encode(base64_decode($content, true)) === $content) {
                $content = base64_decode($content);
            }

            if (preg_match_all($pattern, $content, $matches)) {
                $string = $matches[0];
                $useremail = str_replace($config->fields['requestlabel'], "", $string);
                $useremail = str_replace(" ", "", $useremail); // remove possible spaces
                $user = new User();
                if (isset($useremail[0]) && filter_var($useremail[0], FILTER_VALIDATE_EMAIL)) {
                    if ($user->getFromDBbyEmail($useremail[0])) {
                        $ticket->input['_users_id_requester'] = $user->fields['id'];
                    } elseif ($config->fields['allow_anonymous_requester']) {
                        $ticket->input['_users_id_requester'] = 0;
                        $ticket->input['_actors']['requester'][0]['itemtype']          = User::class;
                        $ticket->input['_actors']['requester'][0]['items_id']          = 0;
                        $ticket->input['_actors']['requester'][0]['use_notification']  = 1;
                        $ticket->input['_actors']['requester'][0]['alternative_email'] = $useremail[0];
                    } else {
                        return $ticket;
                    }

                    //$mailgate = new MailCollector();
                    //$mailgate->getFromDB($ticket->input['_mailgate']);
                    $rule_options['ticket']              = $ticket->input;
                    //$rule_options['headers']             = $mailgate->getHeaders($ticket->input['_message']);
                    $rule_options['headers']             = $ticket->input['_head'];
                    $rule_options['mailcollector']       = $ticket->input['_mailgate'];
                    $rule_options['_users_id_requester'] = $ticket->input['_users_id_requester'];
                    $rulecollection                      = new RuleMailCollectorCollection();
                    $output                              = $rulecollection->processAllRules(
                        [],
                        [],
                        $rule_options,
                    );
                    foreach ($output as $key => $value) {
                        $ticket->input[$key] = $value;
                    }
                }
            }
        }

        return $ticket;
    }

    /**
     * @param  CommonDBTM $item
     *
     * @return void
     */
    public static function pluginYagpItemUpdate(CommonDBTM $item): void
    {
        $config = PluginYagpConfig::getInstance();

        switch ($item::class) {
            case Ticket::class:
                /** @var Ticket $item */
                if ($config->fields['recategorization']) {
                    self::ticketRecategorization($item);
                }
                break;
        }
    }

    /**
     * Enforce server-side the "block opening date" option (blockdate.js only disables the field).
     *
     * @param  Ticket $item
     * @return void
     */
    public static function pluginYagpPreTicketUpdate(Ticket $item): void
    {
        if (self::$opening_date_update_allowed) {
            return;
        }

        $config = PluginYagpConfig::getInstance();
        if (!empty($config->fields['blockdate']) && is_array($item->input)) {
            unset($item->input['date']);
        }
    }

    /**
     * Update the opening date of a ticket even when "block opening date" is enabled.
     * Only for the plugin's own automatic action, never with user input.
     *
     * @param  Ticket $ticket
     * @param  int    $tickets_id
     * @param  string $date
     * @return bool
     */
    public static function updateOpeningDate(Ticket $ticket, int $tickets_id, string $date): bool
    {
        self::$opening_date_update_allowed = true;
        try {
            return $ticket->update(['id' => $tickets_id, 'date' => $date]);
        } finally {
            self::$opening_date_update_allowed = false;
        }
    }

    /**
     * itemAdd
     *
     * @param  CommonDBTM $item
     * @return void
     */
    public static function pluginYagpItemAdd(CommonDBTM $item): void
    {
        $config = PluginYagpConfig::getInstance();

        switch ($item::class) {
            case ITILFollowup::class:
                /** @var ITILFollowup $item */
                if ($config->fields['autoclose_rejected_tickets']) {
                    self::autocloseRejectedTickets($item);
                }
                // Runs once the followup is stored, so a rejected followup never alters the ticket
                if ($config->fields['observers_affect_status']) {
                    self::observersAffectStatus($item);
                }
                break;
            case ITILSolution::class:
                /** @var ITILSolution $item */
                $solutiontypes = importArrayFromDB($config->fields['solutiontypes']);
                if (in_array($item->fields['solutiontypes_id'], $solutiontypes)) {
                    self::autocloseTicket($item);
                }
                break;
        }
    }

    /**
     * @param  Ticket $ticket
     *
     * @return void
     */
    public static function ticketRecategorization(Ticket $ticket): void
    {
        if (isset($ticket->oldvalues["itilcategories_id"])) {
            $ticket_cat = new self();
            $ticket_cat->getFromDBByCrit(["tickets_id" => $ticket->fields["id"]]);
            if (empty($ticket_cat->fields)) {
                $ticket_cat->add([
                    "tickets_id"                    => $ticket->fields["id"],
                    "plugin_yagp_itilcategories_id" => $ticket->oldvalues["itilcategories_id"],
                ]);
            }
        }
    }

    /**
     * @param ITILFollowup &$followup
     *
     * @return void
     */
    public static function observersAffectStatus(ITILFollowup &$followup): void
    {
        $parent     = $followup->input['itemtype'] ?? '';
        $parents_id = $followup->input['items_id'] ?? 0;
        $users_id   = Session::getLoginUserID();

        if (
            $parent !== Ticket::class
            || $parents_id <= 0
            || $users_id <= 0
        ) {
            return;
        }

        $is_pending = $followup->input['pending'] ?? 0;
        $is_private = $followup->input['is_private'] ?? 0;

        if ($is_pending || $is_private) {
            return;
        }

        $parent_item = $parent::getById($parents_id);
        /** @var Ticket $parent_item */
        if ($parent_item->fields['status'] == Ticket::WAITING) {
            $observers = $parent_item->getActorsForType(CommonITILActor::OBSERVER);
            $observers_row_id = 0;
            // TODO: maybe check groups too in the future
            foreach ($observers as $observer) {
                if ($observer['itemtype'] == User::class && $observer['items_id'] == $users_id) {
                    $observers_row_id = $observer['id'];
                    break;
                }
            }

            if (!$observers_row_id) {
                return;
            }

            $pendingreason_item = new PendingReason_Item();
            $pr_criteria = [
                'itemtype'          => $parent_item::getType(),
                'items_id'          => $parent_item->getID(),
                'pendingreasons_id' => ['>', 0],
            ];
            if ($pendingreason_item->getFromDBByCrit($pr_criteria)) {
                // TODO: count followups since the pending reason creation
                // TODO: for pending reasons with followups_before_resolution over 1
                // The wait is lifted regardless of followups_before_resolution,
                // so pending reasons without automatic closure (0) work too.
                $new_value = $pendingreason_item->fields['previous_status'] ?: Ticket::ASSIGNED;
                $pendingreason_item->delete(['id' => $pendingreason_item->getID()], true);
                $old_value = $parent_item->fields['status'];
                $parent_item->fields['status'] = $new_value;
                $parent_item->updateInDB(
                    ['status'],
                    ['status' => (string) $old_value],
                );
            } else {
                $parent_item->fields['status'] = Ticket::ASSIGNED;
                $parent_item->updateInDB(
                    ['status'],
                    ['status' => (string) Ticket::WAITING],
                );
            }
        }
    }

    /**
     * autocloseRejectedTickets
     *
     * @param  ITILFollowup $item
     * @return bool
     */
    public static function autocloseRejectedTickets(ITILFollowup $item): bool
    {
        /** @var \DBmysql $DB */
        global $DB;

        if (isset($item->input['_close']) && $item->input['_close'] == 0) {
            $parentItemtype = isset($item->fields['itemtype']) ? $item->fields['itemtype'] : null;
            $parentItemsId  = isset($item->fields['items_id']) ? $item->fields['items_id'] : null;

            $config = PluginYagpConfig::getInstance();

            $is_table = ITILSolution::getTable();
            $query = [
                'FROM' => $is_table,
                'WHERE' => [
                    //'solutiontypes_id'  => $config->fields['solutiontypes_id_rejected'],
                    'itemtype'          => $parentItemtype,
                    'items_id'          => $parentItemsId,
                    //'status'            => CommonITILValidation::REFUSED
                ],
                'ORDER' => 'id DESC',
                'LIMIT' => '1',
            ];

            $iterator = $DB->request($query);
            $solution = $iterator->current();
            if (
                isset($item->input['requesttypes_id']) &&
                $item->input['requesttypes_id'] != $config->fields['requesttypes_id_reopen'] &&
                count($iterator) > 0 &&
                $solution['solutiontypes_id'] == $config->fields['solutiontypes_id_rejected'] &&
                $solution['status'] == CommonITILValidation::REFUSED
            ) {
                if ($parentItemtype == Ticket::class) {
                    $ticket = new $parentItemtype();
                    // Only the requester refusing the solution may trigger the closure,
                    // not any user able to add a followup.
                    $actor = self::getFollowupActor($item);
                    if (
                        $actor > 0
                        && $ticket->getFromDB($parentItemsId)
                        && $ticket->isUser(CommonITILActor::REQUESTER, $actor)
                    ) {
                        $ticket->update(['id' => $parentItemsId, 'status' => Ticket::CLOSED]);
                    }
                }
            }
        }

        return true;
    }

    /**
     * User who actually wrote the followup.
     *
     * The followup users_id cannot be trusted on its own: core keeps any users_id sent
     * with the request. It is only trusted when GLPI itself is collecting mail, where
     * core sets it from the sender and there is no user session to rely on.
     *
     * @param  ITILFollowup $followup
     * @return int
     */
    private static function getFollowupActor(ITILFollowup $followup): int
    {
        if (self::isMailCollectorFollowup($followup)) {
            return (int) ($followup->fields['users_id'] ?? 0);
        }

        return (int) Session::getLoginUserID();
    }

    /**
     * Whether the followup was created by the mail collector.
     *
     * `_auto_import` is a plain input key a web user could send too, so it is only
     * accepted together with an execution context a request cannot fake: a cron run
     * (CLI or the session-less /front/cron.php) or the "Get email tickets now" action.
     *
     * @param  ITILFollowup $followup
     * @return bool
     */
    private static function isMailCollectorFollowup(ITILFollowup $followup): bool
    {
        /** @var \Glpi\Kernel\Kernel|null $kernel */
        global $kernel;

        if (empty($followup->input['_auto_import'])) {
            return false;
        }

        if (Session::isCron()) {
            return true;
        }

        if (isCommandLine()) {
            return false;
        }

        $request = $kernel?->getMainRequest();

        return $request !== null
            && $request->getPathInfo() === '/front/mailcollector.form.php'
            && $request->request->has('get_mails');
    }

    /**
     * @param  ITILSolution $solution
     *
     * @return bool
     */
    public static function autocloseTicket(ITILSolution $solution): bool
    {
        // itemtype and items_id do not change: they are sent because other plugins (e.g. More Options)
        // read them from the input in their pre_item_update hook
        $solution->update([
            'id'                => $solution->fields['id'],
            'itemtype'          => $solution->fields['itemtype'],
            'items_id'          => $solution->fields['items_id'],
            'status'            => CommonITILValidation::ACCEPTED,
            'date_approval'     => date("Y-m-d H:i:s"),
            'users_id_approval' => $solution->fields['users_id'],
        ]);

        if ($solution->fields['itemtype'] == Ticket::class) {
            $itemtype = new $solution->fields['itemtype']();
            $itemtype->getFromDB($solution->fields['items_id']);
            $itemtype->update([
                'id'     => $solution->fields['items_id'],
                'status' => Ticket::CLOSED,
            ]);

            return true;
        }

        return false;
    }

    /**
     * @param array $params
     *
     * @return void
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps
    public static function plugin_yagp_postItemForm(array $params): void
    {
        if (!isset($params['item']) || !($params['item'] instanceof CommonDBTM)) {
            return;
        }

        switch (get_class($params['item'])) {
            case 'Ticket':
                $id = $params['item']->getID();
                if ($id <= 0) {
                    return;
                }

                $ticket = $params['item'];
                $ticket_cat = new self();
                $ticket_cat->getFromDBByCrit(["tickets_id" => $id]);
                if (!empty($ticket_cat->fields)) {
                    if ($ticket_cat->fields["plugin_yagp_itilcategories_id"] !== $ticket->fields["itilcategories_id"]) {
                        $cat = new ITILCategory();
                        $cat->getFromDB($ticket_cat->fields["plugin_yagp_itilcategories_id"]);
                        if (!empty($cat->fields)) {
                            $cat_name = self::jsString($cat->fields["name"]);
                            $script = <<<JAVASCRIPT
$(document).ready(function(){
    if( $('#recategorized').length ==0)  {
        $("span[id^='category_block_']").after(
            "<div id='recategorized' class='form-field row col-12 d-flex align-items-center mb-2'>" +
                "<label class='col-form-label col-xxl-4 text-xxl-end'>" +
                    __("Initial category","yagp") +
                "</label>" +
                '<div class="col-xxl-8  field-container">' +
                    '<span class="entity-badge" title="techs-tickets">' +
                    '<span class="text-nowrap"></span></span>' + 
                '</div>' +
            "</div>");
        $('#recategorized .text-nowrap').text({$cat_name});
    }
});
JAVASCRIPT;
                            echo Html::scriptBlock($script);
                        } else {
                            $cat_name = self::jsString(__("without"));
                            $script = <<<JAVASCRIPT
$(document).ready(function(){
    if( $('#recategorized').length ==0)  {
        $("span[id^='category_block_']").after(
            "<div id='recategorized' class='form-field row col-12 d-flex align-items-center mb-2'>" +
                "<label class='col-form-label col-xxl-4 text-xxl-end'>" +
                    __("Initial category","yagp") +
                "</label>" +
                '<div class="col-xxl-8  field-container">' +
                    '<span class="entity-badge" title="techs-tickets">' +
                    '<span class="text-nowrap"></span></span>' +
                '</div>' +
            "</div>");
        $('#recategorized .text-nowrap').text({$cat_name});
    }
});
JAVASCRIPT;
                            echo Html::scriptBlock($script);
                        }
                    }
                }
                break;
        }
    }

    /**
     * @param array $params
     *
     * @return void
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps
    public static function plugin_yagp_preShowItem(array $params): void
    {
        $config = PluginYagpConfig::getInstance();
        if (
            $config->fields['hide_historical'] &&
            $_SESSION["glpiactiveprofile"]["interface"] == "helpdesk"
        ) {
            if (isset($params['item']) && $params['item'] instanceof CommonDBTM) {
                switch (get_class($params['item'])) {
                    case 'Ticket':
                        $script = <<<JAVASCRIPT
$(document).ready(function() {
    $("a[data-bs-target^='#tab-Log']").css({display:"none"});
});
JAVASCRIPT;

                        echo Html::scriptBlock($script);
                }
            }
        }
    }

    /**
     * @param TicketSatisfaction $item
     *
     * @return false|TicketSatisfaction
     */
    // phpcs:ignore PSR1.Methods.CamelCapsMethodName.NotCamelCaps
    public static function plugin_yagp_preItemUpdate(TicketSatisfaction $item): false|TicketSatisfaction
    {
        $input = $item->input;
        if (isset($input['satisfaction']) && $input['satisfaction'] < 4) {
            if (empty($input['comment'])) {
                $item->input = [];
                Session::addMessageAfterRedirect(
                    __('You must provide a comment to close the ticket with less than 3 stars', 'yagp'),
                    false,
                    ERROR,
                );
                return false;
            }
        }

        return $item;
    }

    /**
     * @param  Migration $migration
     *
     * @return void
     */
    public static function install(Migration $migration): void
    {
        /** @var \DBmysql $DB */
        global $DB;

        $default_charset = DBConnection::getDefaultCharset();
        $default_collation = DBConnection::getDefaultCollation();
        $default_key_sign = DBConnection::getDefaultPrimaryKeySignOption();

        $table = self::getTable();
        if (!$DB->tableExists($table)) {
            $migration->displayMessage("Installing $table");
            $query = "CREATE TABLE IF NOT EXISTS `$table` (
                `id` INT {$default_key_sign} NOT NULL AUTO_INCREMENT,
                `tickets_id` INT {$default_key_sign} NOT NULL,
                `plugin_yagp_itilcategories_id` INT {$default_key_sign} NOT NULL,
                `is_recategorized` TINYINT NOT NULL DEFAULT '1',
                PRIMARY KEY (`id`),
                UNIQUE KEY `unicity` (`tickets_id`),
                KEY `tickets_id` (`tickets_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET={$default_charset}
                COLLATE={$default_collation} ROW_FORMAT=DYNAMIC;";
            $DB->doQuery($query);
        }

        // Register once at install time (core skips it if it already exists).
        CronTask::register(
            self::class,
            'pluginyagpticketsatisfaction',
            DAY_TIMESTAMP,
            [
                'state'     => CronTask::STATE_DISABLE,
                'mode'      => CronTask::MODE_EXTERNAL,
                'hourmin'   => 0,
                'hourmax'   => 24,
            ],
        );
    }

    /**
     * @param  Migration $migration
     *
     * @return void
     */
    public static function uninstall(Migration $migration): void
    {
        $table = self::getTable();
        $migration->displayMessage("Uninstalling $table");
        $migration->dropTable($table);
    }
}
