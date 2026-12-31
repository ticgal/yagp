# YAGP GLPI Plugin CHANGELOG

## 4.0.2 - 2026-12-31
### Bugfixes
- Auto-close by solution type no longer fails when the More Options plugin is active

## 4.0.1 - 2026-11-12
### Bugfixes
- Satisfaction expiry automatic action no longer expires surveys in entities without a time limit (duration 0), and reads the survey duration like GLPI does, including inherited entity settings
- Three configuration strings now use the plugin translation domain
- The deprecated `checkAllocatorAccess()` and `getAllocatorPermission()` helpers now log a deprecation notice
### Security
- Autoclose rejected tickets: the requester check uses the logged-in user (or the sender of a collected mail) instead of the user sent with the followup, so another user can no longer close the ticket in the requester's name
- Install and upgrade warn about profiles that still hold the "See group tickets only" right, which is no longer applied since 3.0.1; the right is now only removed on uninstall, so administrators can review those profiles

## 4.0.0 - 2026-11-03
### Features
- GLPI 12 support (GLPI 11 is no longer supported by this branch)
- Classes moved to `src/` with the `GlpiPlugin\Yagp` namespace. The legacy `PluginYagp*` names are kept as deprecated aliases
- YAGP configuration requires re-authentication, like the GLPI configuration
- Includes the bug and security fixes from 3.0.3

### Security
- Quick transfer form only accepts tickets the user can update (any item type could be transferred before)
- Automatic transfer must be confirmed with a button (POST) and only moves the ticket to an entity the user can access
- Quick transfer requires the transfer right
- Satisfaction modal checks that the user can view the ticket
- Remove `front/postshowitem.form.php`, which allowed updating any satisfaction survey
- Plugin tables can no longer be edited through the generic GLPI forms (`/plugins/yagp/front/ticket.form.php`)
- Escape category and entity names injected in the ticket form

### Bugfixes
- Uninstall removes the plugin tables and automatic actions
- Remove the "See group tickets only" profile right left by 2.3.0 - 3.0.0
- Disabling "Change solved date" only removes its own automatic action
- Configuration fields added by a migration are available during the same upgrade
- URLs work when GLPI is installed in a subdirectory

## 3.0.3 - 2026-10-23
### Bugfixes
- Observers now lift the waiting status when the pending reason has no automatic closure; the status change now happens after the followup is stored
- Fix configuration page failing to render with strict Twig variables (missing `params` for the form buttons)
- Automatic transfer: fix misspelled cartridge options and add the missing supplier and location options, which core treated as "delete permanently"
- Uninstall now drops the plugin tables and removes the old "See group tickets only" profile right
- Reinstalling reuses the existing "Auto-close rejected tickets" solution type and "Reopen ticket" request type instead of creating duplicates
- Satisfaction cron task is registered at install instead of on every request
- Satisfaction modal stylesheet now works when GLPI is served under a sub-path
- Remove dead code (allocator SQL, unused tab hooks)
- Satisfaction modal only opens for users who can answer the survey; technicians no longer get an access denied modal that reopens on every reload
- Invalid transfer lists now return a 400 error page instead of a blank page
- "Change solved date" automatic action adjusts the opening date again: the date was sent without seconds (rejected by GLPI) and was dropped when "Block opening date" was enabled
### Security
- Quick transfer: the confirmed transfer reads the ticket from the POST body only
- Transfer: the list sent to the core transfer is rebuilt from the checked integer ids
- Solved date cron: query built with the query builder instead of raw SQL
- Re-categorization history can no longer be created, edited or purged from the web (core generic form route); only the plugin writes it
- Transfer: check update rights on every ticket, only allow tickets and stop forwarding request data as transfer options
- Escape ticket/entity/category names in the transfer modal, transfer result message, ticket form and search results (stored XSS)
- Satisfaction modal: require view rights on the ticket and update rights on the survey
- Quick transfer: require the transfer right and confirm the automatic transfer through a POST
- Remove unused satisfaction form script
- Category search selector respects entity restrictions
- Security warning next to the "Replace ticket requester (mailcollector)" option
- Replace ticket requester: only process real mail collector messages, so other ticket creation paths can no longer re-run the mail rules and change the ticket entity
- Autoclose rejected tickets: only a followup written by a requester of the ticket closes it
- Quick transfer: the automatic transfer is only done when the user can access the destination entity
- Block opening date: the option is now also enforced on the server

## 3.0.2 - 2026-09-08
### Bugfixes
- Fix syntax error in `showSatisfactionModal()` that prevented the plugin from being installed
- Fix "Transfer to" modal: entity dropdown was clipped/unusable when the iframe height was calculated too small on load

## 3.0.1 - 2025-03-20
### Bugfixes
- GLPI 11 deprecate see group tickets only

## 3.0.0 - 2025-01-16
### Features
- GLPI 11 support

## 2.6.0 - 2025-08-20
### Features
- New config option: Observers have an effect on pending tickets
- Self Service users doesn't have gototicket function

### Bugfixes
- Check items before transferring them

## 2.5.0 - 2025-06-09
### Features
- Display modal window after the ticket is closed to complete the satisfaction survey

## 2.4.1 - 2024-11-18
### Bugfixes
- Session control and better conditions

## 2.4.0 - 2024-11-11
### Features
- New Config option: Change default satisfaction
- New automatic action expired satisfaction removal

## 2.3.2 - 2024-06-10
### Bugfixes
- Fix strong typing definition #22663

## 2.3.1 - 2024-03-11
### Bugfixes
- Blockdate option fixed

## 2.3.0 - 2024-03-08
### Features
- Multiple solutions to autoclose tickets #19630
- Allow anonymous requester #19798
- See my group-assigned tickets only profile #20128

## 2.2.3 - 2024-01-15
### Bugfixes
- Fix reopened autoclosed tickets, second solution always closes the ticket

## 2.2.2 - 2024-01-03
### Bugfixes
- Fix requester replacement for mailcollector #19272

## 2.2.1 - 2023-10-18
### Bugfixes
- Fix transfer option ajax form
- Fix locales

## 2.2.0 - 2023-10-11
### Features
- Quick ticket transfer #17808
- Autoclose tickets with refused solutions #17833
- Reopen autoclosed tickets
- Deprecated automatic action for contracts #17878

## 2.1.1 - 2022-12-01
### Bugfixes
- Remove logs #12492

## 2.1.0 - 2022-09-30
### Features
- New Config option: Enable re-categorization tracking #11262
- New Config option: Hide historical tab to post-only users #11328
- New Config option: Enhance Private task/followup view #11432

### Bugfixes
- Fix "Go to ticket" field display at horizontal layout #11396
- Change "Go to ticket" input size #11396
- Migrate new config fields on update #11479

## 2.0.0
### Features
- GLPI 10 Compatibility #10285
### Bugfixes
- Change default minimum validation required option fixed #10285
- Go to ticket option fixed (Different HTML structure) #10285
- User mail returns array instead of string fixed #10285 
- Fixed menu option deprecated #10285
- Only execute script when date is not null #10298

## 1.4.0
### Features
- New Config option: Change default minimum validation required (TicketValidation) #10254

## 1.3.1 - Unreleased
### Bugfixes
- Rerun mail rules

## 1.3.0 - Unreleased
### Features
- New Config option: Replace ticket requester (mailcollector)
- Localazy integration

## 1.2.0
### Features
- New option to allow blocking the opening date field in the tickets

## 1.1.1
### Bugfixes
- fixed Impersonate incompatibility
- fixed Formcreator incompatibility

## 1.1.0
### Features
- Compatible with GLPI 9.5
- Fixed toolbar
- Go to ticket (by ticket Id)
