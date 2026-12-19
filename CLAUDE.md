**Rules from the project owner** (details in AGENTS.md, section 2):

- Never reset, migrate or seed the database in `.env`. Report the command that is needed instead.
- The Quran, Hadith, import log and user tables are live on production. Change them only with a new migration file, never by editing an existing one (AGENTS.md, section 9).
- No browser checks.
- Ask before running any test, and wait for the answer. Then run only the tests that the change needs, once.

@AGENTS.md
