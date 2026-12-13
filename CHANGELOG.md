# Changelog

## 1.0.0

- First stable release, with the filter 1.0.0. The 11 checks (`uml_match`, `uml_errors`, `wbs`, `cpm`, `gantt_target`, `order_sort`, `scrum_sim`, `doc_lint`, `evm`, `risk` and `find_errors`) are graded by the same rules as in the browser; the demo quiz of 13 questions earns the full mark with the model answers in English and in Serbian.

## 0.9.0 (not released)

- Check `find_errors`: the student gets a faulty exercise of any plan or process kind, marks the rows that are wrong and writes why. The marks are compared with the rows that differ from the correct exercise; a wrong mark costs a part of a defect. The reasons are part of the answer and the teacher reads them in the review of the attempt.

## 0.8.0 (not released)

- Check `risk` also covers stakeholders (the place on the power and interest grid, how many to manage closely, the greatest power times interest) and change requests (new duration and cost, percents, who decides, how many go to the board).
- Check `doc_lint` also marks a form of sections (a charter, minutes, a report): each section needs enough words and the required terms must be used.

## 0.7.0 (not released)

- Check `risk`: the student works out the asked values of a risk register (scores, levels, expected values, total, highest risk), of a Monte Carlo run (chance of meeting the deadline, P50, P80, P90), of make or buy (costs, cheaper way, break-even quantity) or of a weighted matrix of vendors (weighted scores, best choice); the teacher chooses which in the exercise.

## 0.6.0 (not released)

- Check `evm`: the student works out the asked indices and forecasts of earned value (CV, SV, CPI, SPI, EAC, ETC, VAC, TCPI and the cost and schedule status) from the cumulative figures; the teacher chooses which and the forecast method in the exercise.

## 0.5.0 (not released)

- Checks `order_sort`, `scrum_sim` and `doc_lint`; the student gets the exercise without its solution.

## 0.4.0 (not released)

- Checks `wbs`, `cpm` and `gantt_target` on work breakdown structures and schedules, graded on the server.

## 0.3.0 (not released)

- Questions with sequence, activity, component and deployment diagrams.

## 0.2.0 (not released)

- The question type with the checks `uml_match` and `uml_errors`: editing form with the diagram editor, grading, feedback on the differences, backup and restore, Moodle XML.

## 0.1.0 (not released)

- Phase 0: plugin skeleton and the PHP copy of the engine, tested against the shared vectors. The question type is hidden until it has checks.
