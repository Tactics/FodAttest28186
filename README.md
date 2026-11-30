# FOD Attest 281.86
[![Build][ico-build]](https://github.com/Tactics/FodAttest28186/actions)
[![Test Coverage](https://github.com/Tactics/FodAttest28186/blob/main/badge-coverage.svg)](https://satis.tactics.be/#tactics/fodattest28186)

Package to standardize the creation of tax certificates 281.86 for costs of childcare
in a structured way and export it to XML for digital submission.

## Install

Make sure to add this to the *"repositories"* key in your ```composer.json```
since this is a private package hosted on our own Composer repository generator Satis.

```bash
"repositories": [
    {
        "type": "composer",
        "url": "https://satis.tactics.be"
    }
]
````

Then run the following command

``` bash
$ composer require tactics/fod-attest-28186
```

## Context
Starting from 2023 onward the tax certificate 281.86 (Costs of childcare) must be delivered digitally to the government.
This will be done through Belcotax On Web.

[All technical documentation](https://financien.belgium.be/nl/E-services/Belcotaxonweb/technische-documentatie) can be found here.
Every following link is also found on the website.

Every year specs get updated and this package must be updated accordingly.
This is the [brochure](https://financien.belgium.be/sites/default/files/downloads/161-belcotax-brochure-2022-20221209-nl.pdf) with all changes and explanation of fields/validation of fields.
The change in specs also means there is a new validation module. Sadly the government only provides us with the new validation module at the start of a new year.

The module for Fiscal Year 2021 can be found [here](https://ccff02.minfin.fgov.be/CCFF_SP7_2021/jnlp/belcotax.jnlp). This means this module still validates on addresses being only 32 characters long while the spec changed to 200 chars for this fiscal year.

There also is an [FAQ](https://financien.belgium.be/sites/default/files/downloads/161-belcotax-brochure-2022-20221209-nl.pdf) specifically answering questions regarding certificate 281.86.

## Technical information

This package supports **PHP 7.3 up to 8.x** (since 4.0) because it will also be used by applications that lag behind on PHP versions.
In an ideal world we write this packaged in the latest PHP version and have rector make a build to an older PHP version.
This package would be the ideal test case for such a setup.

## Belcotax-on-web 2.0 (income year 2026 and later)

From income year 2026 Belcotax only accepts JSON Lines; the XML generator stays for income years up to 2025.
Build the model with your own keys and export it:

```php
use Tactics\FodAttest28186\JsonLines as Belcotax;

$home = new Belcotax\Address('Voorbeeldstraat', '12', null, '2000', 'Antwerpen', 'BE');
$attest = new Belcotax\FiscaalAttest(
    'F86-2026-981',                                   // key base: fiches become F86-2026-981-1, -2, ...
    Belcotax\Organisator::organisation('ORG-12', '0308357159', 'Stad Voorbeeld - Sportdienst', $home),
    new Belcotax\Schuldenaar('P-1', '99090999997', 'Peeters', 'An', $home),
    new Belcotax\Child('C-1', '00000000128', 'Peeters', 'Lotte', new DateTimeImmutable('2019-05-01'), $home),
    [new Belcotax\Periode(new DateTimeImmutable('2026-07-06'), new DateTimeImmutable('2026-07-10'), '4.5', '17.30', '77.85')]
);
$contact = new Belcotax\Contact('C-SPORT', 'belcotax@example.org', 'nl', 'Jan', 'Janssens', '+32470123456');

$export = (new Belcotax\JsonLinesExporter())->export($contact, [$attest]);
file_put_contents('281-86.jsonl', $export->content());
$written = $export->ficheKeys();                      // ['F86-2026-981-1']

$report = $export->report();
foreach ($report->skippedAttests() as $skipped) {     // left out of the file, with all their fiches
    foreach ($skipped->reasons() as $reason) {
        echo $skipped->keyBase(), ': ', $reason->code(), ' - ', $reason->message(), PHP_EOL;
    }
}
foreach ($report->warnings() as $warning) {           // written, but Belcotax will warn
    echo $warning->keyBase(), ': ', $warning->reason()->message(), PHP_EOL;
}
```

Every attest is validated first, so the file is always accepted as a whole: an invalid attest is left out and listed
in `skippedAttests()`, an invalid contact, organisator or certifier in `invalidResources()`. Translate a `Reason` on
`code()` and `parameters()` (the tokens are documented on `Reason`); `message()` is English. A key that is reused with
different data throws `DuplicateKeyException`.

Pass amounts as decimal strings (or integers), never as floats. The schema version is a constant in
`SchemaVersion`: a new FOD schema version means a new release of this package.

## Code Documentation

Code should always be documented as to what they mean in function of the tax certificate

## Dependencies

When this package requires a new dependency make sure to install it through the docker container.
That way we can make sure the dependency is never out of sync with the php/composer version

## Change log

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Testing

``` bash
$ composer test
```

## Static analysis

``` bash
$ composer phpstan
```

## Contributing

Please see [CONTRIBUTING](CONTRIBUTING.md) and [CODE_OF_CONDUCT](CODE_OF_CONDUCT.md) for details.

## Security

If you discover any security related issues, please email info at tactics dot be instead of using the issue tracker.

## Credits

- [Jan Dries][link-author]
- [Gert van den Buijs][link-coauthor]
- [All Contributors][link-contributors]

Development of this library is sponsored by [Tactics]([link-owner]).

## License

The Lesser GPL version 3 or later. Please see [License File](LICENSE.md) for more information.

[link-satis]: https://satis.tactics.be/#tactics/fod-attest-28186
[link-author]: https://github.com/TacticsJan
[link-coauthor]: https://github.com/gertvdb
[link-owner]: https://github.com/Tactics
[link-contributors]: ../../contributors

[ico-license]: https://img.shields.io/badge/License-LGPLv3-green.svg?style=flat-square
[ico-build]: https://github.com/Tactics/FodAttest28186/actions/workflows/code_checks.yaml/badge.svg

