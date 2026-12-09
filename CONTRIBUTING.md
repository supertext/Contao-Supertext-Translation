# Contributing

Thanks for helping improve Contao Supertext Translation. The project is maintained by [Supertext](https://www.supertext.com).

## Questions, bugs and ideas

- **Questions and problems:** use the [support form](https://integrations.supertext.com/en/support?platform=contao). You get an answer by email, and the request is tracked as an issue in this repository (without your contact details).
- **Bugs and feature requests:** open an [issue](https://github.com/supertext/Contao-Supertext-Translation/issues). Please include the versions you use, the steps to reproduce and what you expected.
- **Security problems:** never in a public issue. See [SECURITY.md](SECURITY.md).

Issues and pull requests are in English (German, French and Italian are fine too).

## Pull requests

We accept changes as pull requests against `main`:

1. Fork the repository and create a branch.
2. Make your change, following the rules below.
3. Run the tests described in [docs/DEVELOPER.md → tests](docs/DEVELOPER.md#tests).
4. Open the pull request with a short description of what changes and why. The automated checks on the pull request must pass.

A maintainer reviews every pull request from outside Supertext before it's merged.

## What a contribution needs

- **Tests:** new functionality and bug fixes come with tests in the automated test suite. A pull request that adds functionality without tests isn't merged.
- **Documentation:** a change to behaviour, settings or installation updates [INSTALLATION.md](docs/INSTALLATION.md), [USER_GUIDE.md](docs/USER_GUIDE.md), [DEVELOPER.md](docs/DEVELOPER.md) in the same pull request and gets an entry under *Unreleased* in [CHANGELOG.md](CHANGELOG.md).
- **UI languages:** new or changed strings in the user interface need German, French and Italian too (formal address).
- **Code style and checks:** follow the [project's conventions](docs/DEVELOPER.md#code-quality-and-security-checks); new code must not add findings to the static analysis that runs in CI.
- **Bundled libraries:** don't edit the bundled copies of the Supertext SDK and Supertext Plugin Health; they are updated from their own repositories.
- **No secrets:** never commit API keys or passwords.

By contributing you agree that your contribution is licensed under the [MIT license](LICENSE) of this project.
