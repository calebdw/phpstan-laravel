<?php

function ordinaryModelDependency(\App\Account $account): void
{
    $account->getTable();
}
