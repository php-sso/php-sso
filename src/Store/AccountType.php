<?php

declare(strict_types=1);

namespace PhpSso\Store;

/** What kind of account a user is. A type exists when the rules differ: how the account signs in, or who answers for it. */
enum AccountType: string
{
    /** A human, who signs in through the browser. */
    case Person = 'person';

    /** An AI agent, which decides its own steps. Like every account that is not a person, it never signs in as one does: no password, no outside account, no browser session, no administrator rights. */
    case Agent = 'agent';

    /** An automation with a fixed task, such as a scheduled job or a sync script. The same rules as an agent. */
    case Service = 'service';
}
