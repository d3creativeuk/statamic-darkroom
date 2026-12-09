# Changelog

All notable changes to `d3creative/statamic-darkroom` are documented here.

This project follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and
[Semantic Versioning](https://semver.org/spec/v2.0.0.html). Releases are git-tag driven
(`composer.json` carries no `version` field).

## [1.5.0] - 2026-12-09

### Added

- **Generate from an entry.** Every Assets field has a **Generate with Darkroom** button that opens Darkroom in a drawer over the entry. Each image has **Add to field…**, which opens the folder picker in the field's own container (straight into the field's folder when the field is restricted to it or uses a dynamic folder), saves the image there and adds it to the field, replacing the image in a single-image field. While an image is on its way, a spinner beside the button says so, and clicking it opens the drawer again. Nothing changes in your blueprints: it appears for people who can use Darkroom and upload to the field's container, and a new **Darkroom** toggle in each Assets field's settings turns it off for that field.
- **Nano Banana 3** (`gemini-nano-banana-3`), released by Google on 8 December 2026. It costs the same as Nano Banana 2.1 ($0.0336 at 1K, $0.0504 at 2K, $0.113 at 4K, about $0.0017 per image sent with the prompt), takes the tall and panoramic ratios, honours system instructions and remembers earlier revision rounds. It is now the default model and first in the menu, and costs less than half of Nano Banana Pro at 2K. Anyone who has used Darkroom before keeps the model they last chose in their browser. Upscaling suggests it first too: on a test menu with type down to 12px it matched Nano Banana Pro character for character at about 60% of the price. Set `upscale.model` to suggest another model. Its pixel sizes differ from the other models' and were measured at every ratio and size. 0.5K is not offered (it returns and bills a 1K image), and neither is its new 8K size yet. Sites that have published the config need to copy its entry into their `models` to see it.
- **Spend counts the model's thinking.** Google bills every image for the tokens the model spends thinking, at its text rate ($12 per million on Nano Banana Pro, $7.50 on Nano Banana 3 and 2.1, $3 on Nano Banana 2, $1.50 on Lite). On Nano Banana 3 that is about half a cent for a new image, 15% on top of a 1K one, and about 3 cents for a 2K upscale. Each image's own count is now priced and included in Spend; hover over a price to see it. The estimate beside Generate and the Upscale price are still the list price, because the amount varies from image to image, and both now say thinking is billed on top. A published config without `thinking_per_million` uses the shipped rates. Earlier Spend entries are unchanged.

### Fixed

- **The folder and reference pickers list the newest images first.** They showed the container's files A to Z, Statamic's default, so what had just been saved was buried. A container whose `sort_by` is set in its YAML keeps that order.
- **Revise rounds can be named and given alt text before saving.** **Save…** in the Revise panel went straight to the folder picker with the suggested filename and no alt text. It now opens the filename, file type and alt text under the round, with **Write** to suggest the alt text, as on an image's card.

## [1.4.1] - 2026-12-09

### Changed

- **The prompt box clears after Generate**, ready for the next prompt. The prompt it sent stays above its images. Model, size, folder, system instruction and reference images are kept, and if the request fails the text stays so it can be fixed and sent again.

## [1.4.0] - 2026-11-18

### Added

- **Favourites.** A heart on every History card adds the image to your favourites, which get their own tab beside History, shown as a heart with a count. Favourites are personal, are stored on the asset with its other Darkroom data, and can be searched and paged like History.

### Changed

- **Generate while another generation is running.** Up to three generations, upscales or revision rounds can now run at once per person, so the next prompt can go as soon as the last one is sent. Set `batch.max_in_flight` (or `DARKROOM_MAX_IN_FLIGHT`) to change the number; `1` brings back one at a time. Each running generation keeps a PHP worker busy, so see the README before raising it.

## [1.3.1] - 2026-10-30

### Fixed

- The changelog shipped with 1.3.0 listed its changes as Unreleased. They are now dated under 1.3.0. Nothing else has changed.

## [1.3.0] - 2026-10-30

### Added

- **Nano Banana 2.1** (`gemini-nano-banana-2.1`), Google's update to Nano Banana 2, which Google has deprecated in its favour. It costs half as much up to 2K ($0.0336 at 1K, $0.0504 at 2K, $0.113 at 4K), offers 0.5K at about $0.022, honours system instructions and remembers earlier revision rounds. It is listed after Nano Banana Pro, which stays the default.
- **Tall and panoramic aspect ratios** on Nano Banana 2.1: 1:4, 4:1, 1:8 and 8:1, with their pixel sizes measured. Result cards are capped in height so a 1:8 image still fits on screen.

### Changed

- **Unsaved images are no longer deleted after 24 hours.** They have already been paid for, so they now stay until you save or discard them, and a note under each card's buttons says so. `temp.retention_hours` now defaults to `null`; set a number of hours to bring back automatic deletion, and the note then says when each image will go. Every unsaved batch now comes back after a reload, not just the newest ten.
- When Google refuses a request because the project's prepaid credit is used up, the message now says so and points to AI Studio, where credit is added.

## [1.2.0] - 2026-10-09

### Added

- **Reference images.** Give the model up to 14 images to work from as well as the prompt: a style to copy, a product to show, a person or a room to keep. Upload them, drop them on the prompt, or choose them from any asset container you can view, and refer to them in the prompt by number ("in the style of image 1"). Uploads are reduced to a JPEG, kept for a day outside the web root and never added to the asset library, so Glide never processes them. Saved images list their references in History, and Reuse prompt and saved prompts bring back the ones from the library.
- `darkroom:smoke` takes `--reference=` to send reference images, and shows the input image tokens Google billed.
- `darkroom:prune` also removes reference images older than the retention period, as opening the page does.

### Changed

- Estimates and Spend now include images sent with the prompt, which Google bills at a flat rate per image: reference images, and the image being upscaled or revised. That is $0.0011 per image on Nano Banana Pro, about $0.00056 on Nano Banana 2 and about $0.00028 on Lite.

## [1.1.0] - 2026-10-05

### Added

- **Revise.** Pin numbered notes to spots on an image ("remove this door", "add a cityscape here"), add a message for the whole image, and send it back to the model for a new version. Available on unsaved images and in History. The original is left alone.
- **Revision threads.** The Revise panel stays open and shows every round with its notes and the image that came back. Revise from any round to go back and try again. The working area shows one card per thread, with Revisions (n) to reopen it. A saved round keeps the line of rounds that made it, so History can bring the feed back.
- **Rounds remember each other.** The model sees the earlier rounds, so a note can say "undo that". This keeps revision rounds on Google's side for up to 55 days; set `DARKROOM_REVISION_MEMORY=false` to keep nothing there. New images and upscales are never kept.
- **Revision history.** Saving a revised image also saves the original and every round that led to it, at full size, in a `revisions` folder beside it. Clicking a revised image in History shows how it was made, newest first: each image with the notes that produced it, pinned on the image they were written on, down to the original. From there, open it in the asset editor, carry on revising, or delete its revision history. Deleting the image deletes its earlier steps too, unless another image's story or a page still uses them. Set `DARKROOM_SAVE_REVISION_HISTORY=false` to keep none of them.

### Changed

- Unsaved rounds of a revision thread are kept until 24 hours after the thread's latest round, so a long session cannot lose its first rounds before the last is saved.

### Fixed

- A saved round that was moved or renamed no longer drops out of its thread.
- Revising the original again from the Revise panel stays in the same thread instead of starting a new one the panel never showed.
- An image saved straight after Create Folder in the save picker now goes into that folder, not beside it.

### Security

- The README now explains that Statamic's `.meta` files, which hold prompts and revision notes, can be served publicly, and how to block them.

## [1.0.1] - 2026-10-02

### Changed

- The README no longer has a Testing section. Running the test suite is only needed to work on Darkroom itself.
- The README lists the requirement as Statamic 6 rather than a point release. Composer still enforces the exact version.

## [1.0.0] - 2026-10-02

First release.

### Added

- Generate images from the Control Panel with Nano Banana Pro, Nano Banana 2 or Nano Banana 2 Lite, using your own Google API key.
- Google's description of the chosen model is shown below the Model menu.
- Choose aspect ratio (Auto plus ten ratios), quality (1K, 2K, 4K, plus 0.5K on Nano Banana 2), file type (JPEG, WebP or PNG) and a batch size of 1 to 4.
- Estimated cost shown before generating.
- Preview each image, then save it with a filename and alt text into a folder chosen in Statamic's own asset browser, where folders can also be created. Or discard it.
- Filenames are slugified as they are typed or pasted.
- Images are saved at full size, through Statamic's normal upload path.
- Write alt text for an image with one click, using a Gemini text model on the same API key.
- Upscale any unsaved or saved image to a larger size, on any model, with the pixel size and price of each option shown.
- Reusable system instructions, with an optional default.
- Saved prompts that remember their settings.
- History tab listing every saved image, searchable by prompt, filename, alt text or system instruction, and paged like the Assets listing. Click an image to edit the asset in Statamic's own editor without leaving Darkroom, or reuse its prompt and settings, or upscale it.
- Trash. Tick images in History and move them to Trash, where they stay in the asset library and keep working until they are deleted after 30 days. Restore them, or delete them forever from the Trash tab, which appears only while it has anything in it. Darkroom checks whether an image is used on the site first, offers to keep it in the asset library instead, and never deletes a used image automatically.
- Spend tab with an estimated total per month, by model, and an itemised list. Each user sees their own images; the **See everyone's spend in Darkroom** permission shows everyone's.
- Generation and saving run after the response, so no queue worker is needed.
- An expired session says to reload and log in again.
- `darkroom:smoke` and `darkroom:prune` commands.
- Uninstall instructions in the README, including what Darkroom leaves behind.
