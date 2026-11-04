Fomantic UI 2.9.4 runtime subset in rate-star-review
================================================

Human-readable JavaScript and Less source:
https://github.com/fomantic/Fomantic-UI/tree/2.9.4/src
Distribution:
https://registry.npmjs.org/fomantic-ui/-/fomantic-ui-2.9.4.tgz
Build metadata and Gulp tasks:
https://github.com/fomantic/Fomantic-UI/blob/2.9.4/package.json
https://github.com/fomantic/Fomantic-UI/blob/2.9.4/gulpfile.js

To reproduce, extract the pinned npm package and copy the matching dist files
listed in asset-provenance.txt. To rebuild instead, use an isolated compatible
Node/npm toolchain, install the tag's development dependencies and run its
declared Gulp build after configuring semantic.json as upstream documents.
No npm rebuild or toolchain certification is claimed for this patch. Build
tooling and node_modules do not belong in the WordPress runtime package.
The existing compiled assets matched the upstream distribution before the
explicit patch below. The accompanying MIT license and copyright header are
retained; fonts keep their separately stated licenses.

Plugin-specific patch and fonts
------------------------------
No changes to compiled CSS, JavaScript or fonts. The packaged subset matches the pinned upstream distribution. Icon font copyright/license notice is retained in themes/default/assets/fonts/LICENSE_icons.txt; font licensing is distinct from the UI code MIT license. Only icon fonts are bundled; no Lato font files are included.

The provenance receipt records source URLs, hashes and exact modifications.
It does not assert that all upstream components or platforms were retested.
