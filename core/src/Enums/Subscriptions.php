<?php

namespace Core\Enums;

use Illuminate\Validation\Rules\Enum;

/**
 * @method static upsert(array $upsert, string[] $array, string[] $array1)
 */
class Subscriptions extends Enum
{
    public final const CONTACTS_IMPORT = 'contacts_import';
    public final const TEAMPLATES = 'templates';
    public final const GCAL_INTEGRATION = 'gcal_integration';
    public final const NOTES_AND_REMINDERS = 'notes_and_reminders';
    public final const GROUPS_AND_TAGS = 'groups_and_tags';
    public final const DIGITAL_CARD = 'digital_card';
    public final const MERGE_DUPLICATES = 'merge_duplicates';
    public final const CONTACT_EXPORT_IN_CSV = 'contact_export_in_csv';
    public final const PRIORITY_SUPPORT = 'priority_support';

    public const TITLE                           = 'title';
    public const ONE_MONTH_PRICING               = 'one_month_pricing';
    public const TWELVE_MONTHS_PRICING            = 'twelve_months_pricing';

}
