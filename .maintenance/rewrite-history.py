import argparse
import json
import os
import subprocess
from pathlib import Path

import git_filter_repo as filter_repo


def main():
    parser=argparse.ArgumentParser()
    parser.add_argument('--repository',required=True)
    parser.add_argument('--plan',required=True)
    options=parser.parse_args()
    plan=json.loads(Path(options.plan).read_text())
    if 'cleaned_blobs' in plan:
        replacements={old.encode():plan['cleaned_blobs'][new].encode('utf-8') for old,new in plan['blob_replacements'].items()}
    else:
        replacements={old.encode():new.encode('utf-8') for old,new in plan['blob_replacements'].items()}
    os.chdir(options.repository)
    args=['--force','--quiet','--prune-empty','never','--prune-degenerate','never','--preserve-commit-hashes','--preserve-commit-encoding','--replace-refs','delete-no-add','--refs']
    args.extend(plan['filter_refs'])
    args.extend('^'+sha for sha in plan['clean_tips'])
    def replace_blob(blob,metadata):
        if blob.original_id in replacements:
            blob.data=replacements[blob.original_id]
    filtered=filter_repo.RepoFilter(filter_repo.FilteringOptions.parse_args(args),blob_callback=replace_blob)
    filtered.run()
    print(json.dumps({'filtered_refs':len(plan['filter_refs']),'replacement_blobs':len(replacements)}))


if __name__=='__main__':main()
