# TYPO3 extension :: cyLending

A simple TYPO3 extension for lending of objects.

With this extension you can organize the lending of objects. Front-end users can submit a loan request for one or more objects for a certain period of time. This request can go through a simple approval process or can also be approved automatically. A calendar shows which objects are already on loan and for which there are requests.
A warning is issued for loans that overlap in time. External appointment sources can also be integrated using a hook.

## Change log

Not every version listed here has been released. Especially during larger restructurings, intermediate steps are listed as versions of their own, so that it stays clear how the finally released state was reached.

* 6.8.1 :: FIX : Grammar of the message "quantity is too large": it now ends with "Available: 1 piece." instead of "Only 1 piece are available."
* 6.8.0 :: UPD : **There can be only one lending with high priority** per object and period: approving a new one turns an overlapping lending with high priority into an open request again (e.g. to prolong a repair). This replaces the last-but-one sentence of 6.7.0. Lendings without high priority give way only if the free pieces are not enough.
* 6.7.0 :: UPD : **High priority with several pieces:** a request with high priority can now be made and approved even if the free pieces are not enough. Then **all** overlapping lendings without high priority become open requests again (their borrowers are informed) and can be approved anew. If the free pieces are enough, nothing is displaced (until now all overlapping lendings were). Lendings with high priority are never displaced. The approver is warned before how many lendings are affected.
* 6.6.1 :: FIX : Approving a request for an object with several pieces no longer warns about overlapping lendings if enough pieces are free. The warning is only shown for objects which allow overbooking.
* 6.6.0 :: UPD : If there are not enough pieces (error "The loan quantity is too large" or "not available"), no warnings are shown, neither when requesting nor when approving.
* 6.5.1 :: FIX : The quantity field showed 0 for an occupied object which allows overbooking, so only 0 could be chosen; it also stayed 0 after changing to a free period. A lending with a quantity below 1 is now rejected.
* 6.5.0 :: UPD : The prevention reason hook is only called for a plausible period. If "until" is before "from" or the period lies in the past, the hook is skipped and there is no warning, only the error. When approving, a lending which has already started is still checked.
* 6.4.5 :: FIX : The form calculates the free quantity with date and time. It used the date only, so a lending ending or starting on the same day counted as overlapping although the times did not.
* 6.4.4 :: FIX : The mails greet the recipient by name again. A typo in five mail templates (`user:user.lastName`) left the placeholders in the salutation ("Hello %s %s.").
* 6.4.3 :: MTN : Mail paths cleaned up: the entries for folders that do not exist are removed, all mails share the layout folder `Resources/Private/Layouts/` (the layouts in its subfolders were identical copies).
* 6.4.2 :: FIX : `ValidationResults::setConfirmedWarnings()` now marks already added warnings as confirmed (the loop worked on copies). No visible effect so far, because the warnings were always added after the confirmation was set.
* 6.4.1 :: MTN : The calculation of the free quantity (quantity minus approved lendings) exists once now (`LendingService::getAvailableQuantity()`); validation, form and AJAX use it. Unit tests added (`Tests/`). Compatibility: no `_isNew()` (internal, removed in TYPO3 15) and PHP 8.5 deprecations fixed (optional parameters before required ones, implicit nullable).
* 6.4.0 :: ADD : New field "Allow overbooking" for lending objects with a quantity of 1. Until now every single object could be overbooked after confirming a warning. **Existing lending objects keep this behavior (field is on after the update); new lending objects start with overbooking off.** If it is off, a single object can only be lent when it is free. Run the database schema update (new column `allow_overbooking`).
* 6.3.5 :: FIX : The submit button of the lending form is locked with an hourglass (⌛) while the request is running, like the buttons in the other tabs. This prevents double submissions.
* 6.3.4 :: FIX : Approving a request whose end time is already in the past is now rejected ("Lending end time is in the past"); the check never ran before. A request without a lending object no longer causes a PHP error (the message "lending object not specified" is shown).
* 6.3.3 :: MTN : Uniform license header in all own PHP files (`(c) 2025-2026`), license file renamed to `LICENSE.txt`. README restructured (requirements, limitations, installation, configuration, plugin settings, usage) and corrected.
* 6.3.2 :: TRN : Translations cleaned up: all XLIFF files rebuilt with a correct header (`product-name`, `target-language`), English calendar labels and the missing texts added, typos fixed (e.g. "sucessful", "stroniert", "genehmingt"), the broken `% %s` placeholder in the English cancel mails fixed, the wrong German label of `calendarMaxFutureMonth` ("past" instead of "future") fixed, "Du" everywhere, gender-neutral wording without special characters ("Ausleihende Person"), 40 unused texts removed. Backend labels of the tables use the Core key style (`tx_cylending_domain_model_lending.<column>`). The label of `quantity` is now "Quantity" instead of "Total amount".
* 6.3.1 :: MTN : All metadata (title, description, keywords, version, dependencies) is only in the `composer.json`, the `ext_emconf.php` is removed (possible since TYPO3 14.2). The Bootstrap Package 16 (`bk2k/bootstrap-package`) is a requirement. The extension is not uploaded to the TER.
* 6.3.0 :: UPD : **Breaking change:** The static template is replaced by a **site set**. Add the set `cylancer/cy-lending` ("Lending") to your site configuration (Site Management > Sites) **and remove the static template "Lending" from your template records** (not both). The constants `plugin.tx_cylending.view.templateRootPath`, `partialRootPath` and `layoutRootPath` had no effect before (the setup read them, but nothing defined them); own template folders are now set in the site settings (category "Lending"). The setting `defaultItemsPerPage` of the setup was not used by the extension and is removed. Own template paths are now used by the AJAX forms (reservation, my lendings, approval) as well.
* 6.2.1 :: FIX : The plugin registration uses the TYPO3 14 signature of `addPlugin()` (the old call with `'CType'` as third argument would have used `CType` as data structure). The FlexForm is attached to the plugin via `columnsOverrides`, the deprecated `addPiFlexFormValue()` is removed. The plugin has the tab "Settings" with the plugin settings.
* 6.2.0 :: UPD : Backend forms: the fields approver group, observer group, high priority group and total amount of a lending object have help texts. The group name of a lending object is searchable in the backend (the color is not). The start of a new lending is no longer prefilled with a stale timestamp.
* 6.1.3 :: UPD : The plugin setting for the storage location of the frontend users is renamed from `frontendUserStroageUids` (typo) to `frontendUserStorageUids`. Plugins saved before still work (the old value is used as long as the new one is empty). **Open the plugin once, check the storage location of the frontend users and save it** to switch to the new name.
* 6.1.2 :: MTN : TCA and FlexForm cleanup for TYPO3 14: `searchFields` is replaced by `searchable`, four fields of the lending form without a database column (`borrower_comment`, `public_borrower_comment`, `approver_comment`, `public_approver_comment`) and misplaced keys are removed, the number fields of the plugin (usual lending term) are of the type `number`.
* 6.1.1 :: FIX : The index on the column `until` of the lendings is now created. It was defined by an `ALTER TABLE` statement in `ext_tables.sql`, which TYPO3 ignores. Run the database analysis (Maintenance > Analyze Database Structure).
* 6.1.0 :: UPD : jQuery is removed. The script of the lending overview (`Resources/Public/JavaScript/Src/reserveForm.js`) is rewritten in plain JavaScript (`fetch`), the URLs and settings are handed over as `data-*` attributes instead of inline scripts, and the marking of the fields of errors and warnings no longer needs inline scripts in the rendered partial (`data-field`). The file `jquery/jquery.min.js` is not loaded any more. Own templates that need jQuery have to include it themselves.
* 6.0.3 :: UPD : The calendar uses the jQuery-free `Resources/Public/JavaScript/Dist/calendar.js` of the extension `participants` (byte-identical, both extensions share one file; if you change it, copy it into both). Compared to the old version it escapes all texts and ignores events outside of the displayed month grid. The calendar is initialised by `Src/lendingCalendar.js` from `data-*` attributes (no inline script and no `$.ajax` any more).
* 6.0.2 :: FIX : The AJAX controller renders its forms and the validation results with the TYPO3 14 view factory. The removed `StandaloneView` would have caused a fatal error. The validation results are rendered through the new template `Default/ValidationResults.html`, which only embeds the partial.
* 6.0.1 :: FIX : The mails are created by the `TemplatedEmailFactory` (instead of the internal `FluidEmail` class) and sent by the injected mailer. The mail template paths of the site (e.g. the set `typo3/email`) are respected.
* 6.0.0 :: UPD : **Breaking change:** The extension now requires TYPO3 14.3 (and Bootstrap Package 16) and no longer supports TYPO3 13.4. Update from 5.5.1 only. The extension key in the `composer.json` is now `cy_lending` (it was `cylending`, which did not match the folder name). The `ext_tables.php` is removed: the garbage collection of old lendings (45 days) is registered in the TCA of the scheduler task "Table garbage collection" (`Configuration/TCA/Overrides/tx_scheduler_task.php`).

<details>
<summary>Older versions (before 6.0.0)</summary>

* 5.5.1 :: FIX: The mail template paths use numeric keys. With text keys, mails created by the TemplatedEmailFactory failed (TypeError) on sites with own e-mail paths, which includes sites using the set `typo3/email`.
* 5.5.0 :: UPD : The main view refreshs the tab in the background.
* 5.4.1 :: FIX : The list type of the content element is deprecated.
* 5.4.0 :: UPD : Release the bootsrap version 16.
* 5.3.3 :: UPD : Update of the calendar library.
* 5.3.2 :: UPD : Update of the calendar library.
* 5.3.1 :: UPD : Rename "common" to "settings".
* 5.3.0 :: UPD : You can set the 'date has an appointment' color and choose whether to display the appointment count.
* 5.2.2 :: UPD : The reservation submit button changes the text in the case of automatic reservation objects.
* 5.2.1 :: UPD : Update of the calendar library.
* 5.2.0 :: UPD : Remove the oldschool page type handling for ajax connect.
* 5.1.2 :: FIX : Update calendar.js
* 5.1.1 :: FIX : Add missing defaults.
* 5.1.0 :: UPD : You can set how many months you can scroll forward or backward.
* 5.0.3 :: FIX : Display the missing "other" lendings.
* 5.0.2 :: FIX : Removes unused constants.
* 5.0.1 :: FIX : Removes unused constants.
* 5.0.0 :: UPD : Change the all interactions to an ajax communication.
* 4.1.2 :: FIX : Fix the permant disbaled high priority flag.
* 4.1.1 :: UPD : Update (cleaning) TCA configuration
* 4.1.0 :: UPD : UI form: The max quantities are updated, if the object, from or until field is changed (AJAX)
* 4.0.0 :: UPD : Update to TYPO3 13 and Bootstrap 15.
* 3.3.0 :: ADD : After the lean request, you have an button for a new lean request
* 3.2.3 :: ADD : Add hyphens in the calendar detail view.
* 3.2.2 :: Fix : Lendings and availability request with a start date in the past are no longer displayed under “My lendings or “My availability requests”.
* 3.2.1 :: Fix : Replace "appointment symbole" with "appointment symbol".
* 3.2.0 :: ADD : You can set an individual appointment symbol.
* 3.1.0 :: ADD : You can cancel your availability request.
* 3.0.1 :: FIX : Calculation of all lending observer receiver is fixed.
* 3.0.0 :: UPD : Update to TYPO3 12 and Bootstrap 5.
* 2.1.1 :: FIX : Fix the separation between the group with high priority rights and the approver group.
* 2.1.0 :: UPD : Separate the configuration for high priority lendings authorization per object.
* 2.0.2 :: FIX : Small fix automatic approve function and max quantity setting of the group elements.
* 2.0.1 :: FIX : The automatic approve function works now.
* 1.4.0 :: UPD : Add sub lendings.
* 1.3.1 :: CHG : Add small border bottom to an event in the calendar.
* 1.3.0 :: UPD : Add ignore time overlapping function
* 1.2.9 :: CHG : The fix reduces unused detail times.
* 1.2.8 :: CHG : Detail show displays the times better.
* 1.2.7 :: UPD : High priority is persistent now.
* 1.2.6 :: FIX : Fix the time rendering in the calendar.
* 1.2.5 :: UPD : Approvers can create lendings with high priority. (Overrides exists lendings.)
* 1.2.4 :: FIX : Prevent two double requests (UI).
* 1.2.3 :: FIX : Better handling with deleted requests.
* 1.2.2 :: FIX : Prevent two different permits.
* 1.2.1 :: ADD : Make the configuration parser stable.
* 1.2.0 :: ADD : Add an reasons for prevention request API.
* 1.1.7 :: UPD : Release the flexform select tree level.
* 1.1.6 :: CHG : Change the storage uids strategy.
* 1.1.5 :: FIX : The approver tab displays data.
* 1.1.4 :: FIX : Not approved lendings are displayed stripped.
* 1.1.3 :: ADD : Add licence entry in the composer file.
* 1.1.2 :: FIX : Remove debug outputs.
* 1.1.1 :: FIX : Repaire the date format.
* 1.1.0 :: ADD : Add ajax connect for dynamic reloading of the events (lendings).
* 1.0.0 :: FIX : Fix the plugin registration/configuration.
* 0.9.8 :: FIX : Remove debug output
* 0.9.7 :: ADD : Make TypoScript available (always load)
* 0.9.6 :: FIX : Automatic approve
* 0.9.5 :: FIX : Object descriptions (translations)
* 0.9.4 :: ADD : Adds a limit of the next and the previous month button.
* 0.9.3 :: Initial beta version

</details>

## Requirements

* TYPO3 14.3, PHP 8.2 or newer
* Extensions `typo3/cms-scheduler` and the [Bootstrap Package](https://extensions.typo3.org/extension/bootstrap_package) 16 (`bk2k/bootstrap-package`): the templates use Bootstrap 5 classes and the Bootstrap JavaScript (tabs).
* Only the Composer metadata is maintained (`composer.json`); the extension is not uploaded to the TER.

## Limitations

* Only logged-in frontend users can borrow objects.
* One lending plugin per page.

## Installation

1. Install the extension (classic mode: copy it to `typo3conf/ext/cy_lending`, or `composer require cylancer/cy_lending`).
2. Update the database schema (Admin Tools > Maintain > Analyze Database Structure) and flush all caches.
3. Activate the site set (see below).

### Activate the site set

Add the set `cylancer/cy-lending` ("Lending") to your site configuration (Site Management > Sites > your site > Dependencies). The extension no longer has a static template: if you update from 5.x, remove the static template "Lending" from your template records.

Own templates, partials or layouts: enter the folders in the site settings (Site Management > Settings, category "Lending"), e.g. `EXT:my_sitepackage/Resources/Private/Templates/`. The folders are searched in addition to the ones of the extension.

## Configuration

* **Frontend groups:** Create frontend groups for the people who approve requests, who are informed (observers) and who may borrow with high priority. A group is chosen per lending object (see below).
* **Storage folders:** The plugin reads and writes the records in the folders that you choose in the plugin settings (frontend users, lendings, lending objects, other lendings).
* **Scheduler / clean-up:** The table `tx_cylending_domain_model_lending` is cleaned up by the scheduler task "Table garbage collection" (default: lendings older than 45 days). Create the task in the scheduler module if it does not exist yet.
* **Mails:** Approvers, observers and borrowers are informed by e-mail. The sender and mail transport are configured in the TYPO3 install tool (Mail settings).

## Add the plugin to your website

Create a content element of the type "Lending" (plugin) on a page. The plugin tab "Settings" contains the settings below.

| Tab | Setting | Meaning |
|-----|---------|---------|
| Settings | Purposes (suggestions) | Proposals for the purpose field of the form (one per line) |
| Settings | Usual lending term (hours / minutes) | The end time of a request is preset to the start time plus this term |
| Settings | Maximum selectable month in the past / future | How many months the calendar can be scrolled back / forward |
| Settings | Appointment symbol / color / counter | How days with lendings are marked in the calendar |
| Storage locations | Frontend users, lendings, other lendings (read only), lending objects | Folders the plugin reads and writes |
| Prevention reasons | Prevention reason finder (class, title, storage) | Hook for external appointments, see below |

## Features

* Calendar showing borrowed items and items with pending loan requests
* Items can be borrowed automatically or require an approval process
* You always have an overview of your loans and loan requests
* Approvers and other people can be notified about the loan process via email

## Using

### For editors

Here is a simple example of how to set up a rental.

Our items are five mountain bikes.

0. Create a directory structure (optional / recommended)

  This pages/folders structure has proven helpful:

  ![Helpful page structure.](./Documentation/images/be/folderStructure.png "Helpful page structure.")

1. Create the rental items (in the "Objects" folder)::
![Create the lending object: five blue mountain bikes](./Documentation/images/be/createLengingObject.png "Create the lending object: five blue mountain bikes")

Notes:

* **Group name:** \
  If you specify a group name, your item will be assigned to that group later in the form.
* **Lending object** \
  This is the identifier of the loan item.
* **Approver group** \
  If an FE group is specified here, all members of that group will be notified that a loan request for this item has been made. The group members can approve the loan. If no group is specified, the loan is automatically approved.
* **Observer group** \
  If an FE group is specified here, all members of that group will be notified about new and canceled lendings of this item.
* **Can lend with high priority (group)** \
  If yes, these items can be borrowed with high priority. All existing loans during that period will be downgraded on request and the affected people will be notified by email.
* **Total amount** \
  If there are multiple items available for loan, you can specify that number here. Lendings may overlap up to this amount.
* **Allow overbooking** \
  Only for a quantity of 1. If on, the item may be lent although it is already lent in this period, after the borrower confirms a warning (for example, if two events and two loans share a single item). If off, the item can only be lent when it is free. Existing items have it on after the update, new items start with it off.
* **Lending object color** \
  This color is used for the item in the calendar.

2. Create the lending service (FE plugin on the "Lending" page)

2.1. First step
![Step one: Choice Lending ](./Documentation/images/be/createFePlugin.png "Step one: Choice Lending ")

2.2 Second step: Configure
![Step two: Configuration ](./Documentation/images/be/configurationFePluginCommon.png "Step two: Configuration")

Notes on **Common**:

* **Purposes** \
  You can provide loan reasons here to make input easier.
* **Usual lending term (hours / minutes)** \
  Here you can enter the usual lending term. It presets the end of a request.
* **Appointment symbol** \
  In the calendar, days with loans are marked with an icon. You can set the icon here.

Notes on **Storage locations**:

Here you can/should specify different storage locations:

* Where are the FE users and FE groups stored?
* Where are the loan items stored?
* Where should the loans and bookings be saved?
* Where are alternative bookings also stored?

Note on **Prevention reasons**:

Here another extension can provide reasons that argue against a loan. For this, the extension must implement a method (API):

``` php
public static function reasonsForPreventionAction(array $storageUids, \DateTime $from, \DateTime $until, string $visibility = 'ALL'): array
```

The returned texts are shown in the warning as HTML, so the providing extension has to escape them itself (`htmlspecialchars`).

***Example***
In this example the service of the extension [`Cylancer\Participants`](https://github.com/docmcfly/participants) is queried. The request contains the selected Page UIDs and the time period.

### For user

#### Calendar overview

In the calendar view, all loans and loan requests are displayed. Clicking on a day opens a detail view that shows
every loan on the selected date.

When you navigate from month to month, the data are fetched from the server at that point, which can cause slight delays.

Note: On especially busy calendars it may appear that a day is empty—even though it isn’t. Any day that has a symbol
next to the date number has either a loan or a loan request.

Technical note: The [calendar](https://github.com/docmcfly/boostrap5EventCalendar) is also available separately as a JavaScript library on GitHub.

![Calendar overview](./Documentation/images/fe/calendar.png)

#### Lending form

The lending form allows the user to submit a loan request.

 ![Lending form](./Documentation/images/fe/lendingForm.png)

#### Overview of loan requests

In this overview the user sees which loan requests they have already submitted.

![Overview of loan requests](./Documentation/images/fe/overviewLoanRequests.png)

#### Overview of approved loans

This overview lists all approved loan requests.

![Overview of approved loans](./Documentation/images/fe/overviewApprovedLoans.png)

#### Overview of approval requests

If you have permission to loan an item, you can use this list to view, approve, or reject all requests.

![Overview of approval requests](./Documentation/images/fe/overviewApprovalRequests.png)

## Development

Unit tests (PHPUnit) are in `Tests/Unit`. Run them with a PHPUnit of your TYPO3 project or core checkout:

```
TYPO3_AUTOLOAD=/path/to/vendor/autoload.php phpunit -c Tests/phpunit.xml
```
