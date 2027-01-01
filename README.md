![alt XOOPS CMS](https://xoops.org/images/logoXoopsPhp81.png)

## xWhoops module for  [XOOPS CMS 2.5.11+](https://xoops.org)


[![XOOPS CMS Module](https://img.shields.io/badge/XOOPS%20CMS-Module-blue.svg)](https://xoops.org)
[![Software License](https://img.shields.io/badge/license-GPL-brightgreen.svg?style=flat)](http://www.gnu.org/licenses/gpl-2.0.html)

[![Scrutinizer Code Quality](https://img.shields.io/scrutinizer/g/XoopsModules/xwhoops/25x.svg?style=flat)](https://scrutinizer-ci.com/g/XoopsModules/xwhoops/?branch=25x)
[![Latest Pre-Release](https://img.shields.io/github/tag/XoopsModules/xwhoops.svg?style=flat)](https://github.com/XoopsModules/xwhoops/tags/)
[![Latest Version](https://img.shields.io/github/release/XoopsModules/xwhoops.svg?style=flat)](https://github.com/XoopsModules/xwhoops/releases/)

A XOOPS 2.5.11+ module that brings **[whoops](https://github.com/filp/whoops)** error display to XOOPS. It is especially handy for diagnosing failures brought on by unhandled errors, so you can more properly handle them.

Administrators control access to the extended diagnotics, and any group can be granted or denied access.

Outside of the control panel, there is no user interface. It will "just work" when needed.

To add *xwhoops* to your XoopsCore25, follow these steps 
- download the file `xwhoops-v….zip` of a 1.x version from the [releases](https://github.com/XoopsModules/xwhoops/releases), the library is already in it
- unpack it into your system's modules directory, the folder is named xwhoops
- install the xwhoops module in the system administration module page
- grant access by selecting groups in the permissions section

If you work with a Git checkout of the branch `25x`, run `composer install --no-dev` in the folder *xwhoops* first.

If you already use the module in the folder *xwhoops25*: uninstall it, delete that folder and follow the steps above. The folder name is now the same as in the version for XOOPS 2.7.

The Whoops display contains 4 main sections.
- *top left* is the error that was encountered
- *lower left* shows the stack frames, the trace of path of the processing that resulted in the error.
- *top right* shows the code for the currently selected stack frame item. Select a new stack frame to see the related code.
- *lower right* shows environment information such as request parameters, session information, etc.

Note: if the XoopsLogger is enabled, MySQL queries will be shown in the Environment & details section.

### Please visit us on https://xoops.org

Current and upcoming "next generation" versions of XOOPS CMS are crafted on GitHub at: https://github.com/XOOPS
