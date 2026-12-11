# ProjectLab question type (qtype_projectlab)

ProjectLab is a family of three plugins: `filter_projectlab` (diagrams and calculations in the browser), `tiny_projectlab` (a TinyMCE button) and `qtype_projectlab` (quiz questions graded on the server).

**Status:** 0.3.0 alpha. Requires the ProjectLab filter.

Two checks on class, use case, sequence, activity, component and deployment diagrams:

- **Draw the diagram** (`uml_match`): the answer is compared with the correct diagram, element by element and relation by relation, with accepted synonyms, forbidden names and weights. A starting diagram can be given; what it already has earns nothing.
- **Find the errors** (`uml_errors`): the student corrects a diagram with deliberate errors.

The server grades the answer; the rules are in `docs/SEMANTICS.md` of the filter. Questions are part of course backups and Moodle XML export.

## License

GNU GPL v3 or later.
