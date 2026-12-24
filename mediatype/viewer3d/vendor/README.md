# Libraries

Unchanged copies, so that no file is loaded from another server. To update, replace the files with those of the packages.

| Folder | Package | License |
| --- | --- | --- |
| `model-viewer/model-viewer.min.js` | @google/model-viewer 4.4.0, `dist/` (without the link to the source map) | Apache-2.0 |
| `model-viewer/draco` | three 0.183.0, `examples/jsm/libs/draco/gltf/` (Draco by Google) | Apache-2.0 |
| `model-viewer/basis` | three 0.183.0, `examples/jsm/libs/basis/` (Basis Universal by Binomial) | Apache-2.0 |
| `pannellum` | pannellum 2.5.7, `build/` | MIT |

`model-viewer/meshopt.js` is ours: model-viewer has the decoder inside, but turns it on only after it has loaded a script.
