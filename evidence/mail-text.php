<?php
function boxArchiveMail(array $job): string
{
    return "File the attached cumulative archive in the designated records system.\n"
        ."Origin: ".$job['origin']."\nCreated (UTC): ".$job['utc']."\n"
        ."Archive: ".$job['file']."\nSHA-256: ".$job['sha256']."\n"
        ."Retrieve the filed copy and compare its digest. Use the separately held archive password to open it.\n";
}
