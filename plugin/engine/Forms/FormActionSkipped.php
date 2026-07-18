<?php

declare(strict_types=1);

namespace NCanvas\Engine\Forms;

/**
 * An action that had nothing it was allowed to do for this submission — a
 * notification whose recipient cannot read the form's workspace, a role
 * none of whose holders is a member there.
 *
 * Not a failure: the submission is stored and the visitor is told so. The
 * action is recorded as skipped with the reason, which is what someone
 * fixing the form's configuration reads.
 */
final class FormActionSkipped extends \RuntimeException
{
}
