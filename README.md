# ProjectLab question type (qtype_projectlab)

**Website:** [ProjectLab on CodeLab Edu](https://codelabedu.com/uml-project-management-moodle) · [playground](https://codelabedu.com/play-projectlab) · [free question packs](https://codelabedu.com/packs)

ProjectLab is a family of three plugins: `filter_projectlab` (diagrams and calculations in the browser), `tiny_projectlab` (a TinyMCE button) and `qtype_projectlab` (quiz questions graded on the server).

**Status:** 0.9.0 alpha. Requires the ProjectLab filter.

Two checks on class, use case, sequence, activity, component and deployment diagrams:

- **Draw the diagram** (`uml_match`): the answer is compared with the correct diagram, element by element and relation by relation, with accepted synonyms, forbidden names and weights. A starting diagram can be given; what it already has earns nothing.
- **Find the errors** (`uml_errors`): the student corrects a diagram with deliberate errors.

Three checks on plans:

- **Work breakdown structure** (`wbs`): compared with the correct one, with the 100 % rule.
- **Network** (`cpm`): the student fills in early and late times, floats, the critical path and the duration.
- **Schedule target** (`gantt_target`): the student shortens and delays activities to meet a duration, resource and budget limit.

Five checks on processes:

- **Cards** (`order_sort`): put cards in order or into categories.
- **Sprint** (`scrum_sim`): choose the content of a sprint; the server simulates it with the seed of the question.
- **User story** (`doc_lint`): who, what and why, and acceptance criteria as Given, When and Then.
- **Earned value** (`evm`): the student works out indices and forecasts from planned value, earned value and actual cost.
- **Risks and procurement** (`risk`): the student works out the scores, levels and expected values of a risk register, the chance of meeting a deadline in a Monte Carlo run (the server repeats it with the seed), the cost of making or buying, or the weighted score of vendors.

The server grades the answer; the rules are in `docs/SEMANTICS.md` of the filter. Questions are part of course backups and Moodle XML export.

## Support the project

This plugin is free and open source, and every feature in it stays free. If it is useful in your teaching, you can support its development:

- [Sponsor on GitHub](https://github.com/sponsors/blagojevicboban)
- [Donate via PayPal](https://paypal.me/blagojevicboban)

A donation is voluntary. It does not unlock features or buy support. Bug reports and ideas are just as welcome in the issue tracker of this repository.

## License

GNU GPL v3 or later.
