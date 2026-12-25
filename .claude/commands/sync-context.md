# /sync-context

Scan the repo to see what is actually built, then propose doc updates so the docs describe reality. Edit nothing until I approve.

## Steps

1. Preflight: run git status -sb. If the working tree is not clean, stop and report. Run git log dev..HEAD --oneline. Read CLAUDE.md, api/CLAUDE.md and the frontend CLAUDE.md.

2. Scan these locations. If one does not exist, report "not present" and continue:
   - api/app/Domains/* (every domain): Models, Actions, DataTransferObjects, Queries, Policies, Http/Resources/V1, Routes, Events, Listeners, Database/Migrations
   - api/routes/, api/tests/
   - pwa/src/ (domains, pages, components, stores, router) or api/resources/js/
   - .ddev/config.yaml, api/composer.json and the frontend package.json

3. Read every file in docs/.

4. Build a proposal. Edit nothing yet.
   May propose edits to (to describe what exists): CLAUDE.md files, the status lines in the Step-by-step build plan (what is built, what is not), docs/architecture.md under "Deviations", and stale file names, paths and the repo block anywhere in docs/architecture.md.
   Report only, never propose edits to: the rules in docs/architecture.md.
   Every difference between a doc and the code is a mismatch item: "Doc says X. Code says Y. Proposed fix: update the doc." Show both versions. Do not decide which is right.

5. Show the proposal and WAIT. I answer per item "doc" (update the doc) or "code" (the code is wrong). Only after I say "approved", edit the docs. Never change code. Then create ONE commit "docs: sync with <current branch>", staging only the changed doc paths with explicit git add <path>. No Co-Authored-By, no amend, no push.

6. Report: every file changed and what changed, the commit hash, every item left for the code, every item marked unknown.

Rules: describe only what exists. Mark anything you cannot verify as "unknown". Do not change anything else.
