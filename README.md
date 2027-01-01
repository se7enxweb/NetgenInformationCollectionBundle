<h1 align="center">
    <a href="https://www.netgenlabs.com/" target="_blank">
        <img src="https://github.com/netgen/NetgenInformationCollectionBundle/raw/1.x/bundle/Resources/public/admin/images/additional/ic-logo-color.png" />
    </a>
</h1>

<div align="center">
    
[![Build Status](https://img.shields.io/travis/netgen/NetgenInformationCollectionBundle.svg?style=flat-square)](https://travis-ci.com/netgen/NetgenInformationCollectionBundle)
[![Code Coverage](https://img.shields.io/codecov/c/github/netgen/NetgenInformationCollectionBundle.svg?style=flat-square)](https://codecov.io/gh/netgen/NetgenInformationCollectionBundle)
[![Quality Score](https://img.shields.io/scrutinizer/g/netgen/NetgenInformationCollectionBundle.svg?style=flat-square)](https://scrutinizer-ci.com/g/netgen/NetgenInformationCollectionBundle)
[![Downloads](https://img.shields.io/packagist/dt/netgen/information-collection-bundle.svg?style=flat-square)](https://packagist.org/packages/netgen/information-collection-bundle/stats)
[![Latest stable](https://img.shields.io/packagist/v/netgen/information-collection-bundle.svg?style=flat-square)](https://packagist.org/packages/netgen/information-collection-bundle)
[![License](https://img.shields.io/packagist/l/netgen/information-collection-bundle.svg?style=flat-square)](LICENSE)

</div>

The information collection feature makes it possible to gather user input when a node referencing an information collector object is viewed. 
It is typically useful when it comes to the creation of feedback forms, polls, etc.

An object can collect information if at least one of the class attributes is marked as an information collector.
When the object is viewed, each collector attribute will be displayed using the chosen datatype's data collector template. 
Instead of just outputting the attributes' contents, the collector templates provide interfaces for data input. 
The generated input interface depends on the datatype that represents the attribute. ( From eZ legacy [documentation](https://doc.ez.no/eZ-Publish/Technical-manual/3.9/Concepts-and-basics/Content-management/Information-collection)).

This bundle reimplements information collection feature in Ibexa Platform stack.

Database tables
---------------

The forms are stored in `ezinfocollection` and `ezinfocollection_attribute`, the tables Exponential uses as well. A new
project gets them from `exponential:install`. A project that is installed already, and gets the bundle later or did not
have the tables so far, creates them with its next migrations. Tables that exist stay as they are:

```bash
php bin/console ibexa:doctrine:migrations:migrate
```

Tables created by Exponential work as they are. They keep `data_float` in single precision, and on PostgreSQL they number
the rows with a sequence. `ibexa:doctrine:schema:dump-sql --compare` and `ibexa:doctrine:migrations:diff` list these
differences, and SQLite gets the tables rebuilt for them. None of these statements is needed.

License, docs and installation instructions
-------------------------------------------

[License](LICENSE)

[Installation instructions](https://docs.netgen.io/projects/info-collection/en/latest/#)

[Upgrade instructions](https://docs.netgen.io/projects/info-collection/en/latest/#)

[Documentation](https://docs.netgen.io/projects/info-collection/en/latest/#)

[Changelog](https://docs.netgen.io/projects/info-collection/en/latest/#)

## Copyright

Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.

The copyright notices of the original authors stay valid.
