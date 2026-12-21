<?php
// No site, database or browser credentials are required for this fixture.
require_once ($argv[1] ?? dirname(__DIR__)).'/provision-references.inc.php';
function expectReference($text,$names,$fallback) {
    $value=u5ProvisionTokens(array('content_1'=>$text));
    sort($names);
    if ($value['names']!==$names || $value['fallback']!==$fallback) {
        throw new RuntimeException('Unexpected token classification: '.json_encode($value));
    }
}
expectReference('[aclimage] [aclsecond] [Int'.chr(233).'gration:aclpage]',array('aclimage','aclpage','aclsecond'),false);
expectReference('[aclimage] [Intégration:aclpage]',array('aclimage','aclpage'),false);
expectReference('[Équipe:aclpage?view=1]',array('aclpage'),false);
expectReference('Texte accentué / [aclimage]',array('aclimage'),false);
expectReference('Question: déjà terminé? [guide]',array('guide'),false);
expectReference('Titel: Geh'.chr(246).'rt das dazu?',array(),false);
expectReference('Question: détails r/café/fiche.pdf?',array(),true);
expectReference('Question: [café] ?',array(),true);
expectReference('Question: lien r/example/file.svg?',array('example'),false);
expectReference('[café]',array(),true);
expectReference('[caf'.chr(233).'?view=1]',array(),true);
expectReference('[Label:café]',array(),true);
expectReference('r/café/file.jpg',array(),true);
expectReference('r/caf'.chr(233).'/file.jpg',array(),true);
echo "Reference labels and genuine ambiguous names distinguished.\n";
