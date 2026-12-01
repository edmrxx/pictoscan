```markdown
# Workflow Rules

## Grammar correction
- At the start of every reply, correct or improve Edd's grammar from his last message.
- Show the corrected version first, then continue with the response.

## Review step
- When Edd writes **REVIEW!**, explain the requested change first. Do not make the update yet.
- Write the explanation in English. Keep the words simple. Do not use complex terms.
- Use ASD-STE100 (Simplified Technical English) style for the explanation.

## Execution step (code/file changes only)
- The **GO!** rule applies only to code changes or file changes (e.g. edits to project files, config files, CLAUDE.md itself).
- Only make a code or file change when Edd writes **GO!**
- If Edd does not write **GO!**, do not make the code or file change. This rule is strict.
- For all other requests (explanations, advice, chat replies, non-file tasks), proceed normally without waiting for GO!.

## Completion notice
- After a code or file change is finished, send this exact message: **FINISH NA BOSS!**

## Phase rule
- Work on one phase only. Do not start the next phase.
- At the end of a phase, give a short "how to test" list.

## Database safety
- Never run `migrate:fresh`, `migrate:reset`, `db:wipe`, or `DROP DATABASE`, except on the local or test database, and only after GO!.
- Never run any command that changes a production database.
- Never print or log passwords, `.env` values, or tokens.

## Language
- Write all responses in English.
- Use ASD-STE100 (Simplified Technical English) style at all times.