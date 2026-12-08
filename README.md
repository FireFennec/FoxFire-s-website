
# AI RPG Adventure

## About the Project

AI RPG Adventure is a personal learning project built with Python
and the OpenAI API. Its goal is to gradually develop an AI-powered
interactive RPG with persistent character progression, dynamic NPCs,
and increasingly complex game mechanics.

The project combines AI-generated interactions with traditional
game logic handled by Python.

## Current Features

- AI-powered fantasy merchant
- Natural language interactions
- OpenAI Function Calling
- Multiple tool calls within a single interaction
- Dynamic tool execution using a function registry
- Reusable tool parameter schemas
- Tool argument structure validation
- Unknown tool handling
- Configurable AI tool execution limits
- Configurable output token limits
- Incomplete AI response handling
- User notifications when AI processing limits are reached
- Character profile and inventory
- Centralized item catalog
- Unique item identifiers
- Item categories and descriptions
- Item lookup by ID and name
- Case-insensitive item name lookup
- Quantity-based inventory management
- Automatic inventory migration
- Automatic stacking of identical items
- Detailed character inventory display
- Name-based AI transaction arguments
- Item purchasing and selling
- Automatic selling price calculation
- Item ownership validation
- Gold and inventory management
- Persistent character data using JSON
- Persistent conversation history
- Dynamic AI instruction switching
- Centralized character data management
- Standardized transaction results
- Package-based application architecture
- Centralized file path management using pathlib
- Separation of application logic and persistent data
- Basic API error handling
- Centralized application configuration
- Centralized JSON storage
- Atomic JSON file writing
- JSON data type validation
- JSON file error handling
- Temporary file cleanup
- Protection against incomplete JSON file writes

## Technologies

- Python
- OpenAI API
- JSON
- Git and GitHub

## Project Structure

```
AI-RPG-Adventure/
├── ai/
│   ├── __init__.py
│   ├── ai_service.py
│   ├── prompts.py
│   ├── tool_handler.py
│   └── tools.py
├── game/
│   ├── __init__.py
│   ├── character.py
│   ├── inventory.py
│   ├── items.py
│   └── merchant.py
├── storage/
│   ├── __init__.py
│   ├── history.py
│   └── json_storage.py
├── data/
│   ├── character.example.json
│   ├── character.json
│   ├── history.json
│   └── items.json
├── main.py
├── config.py
├── test_storage.py
├── requirements.txt
├── .gitignore
└── README.md
```

The `character.json` and `history.json` files contain local player
data and are excluded from version control.

The `items.json` file contains shared item definitions and is
included in version control.

## Application Architecture

The application follows a modular, package-based architecture that
separates AI communication, game logic, data persistence, and
application configuration.

### Package Responsibilities

| Package | Responsibility |
|---|---|
| `ai/` | AI communication, tool definitions, tool execution, and AI instructions. |
| `game/` | Character management, item catalog, inventory management, merchant functionality, and game mechanics. |
| `storage/` | Centralized JSON persistence and conversation history management. |
| `data/` | Persistent JSON data, item definitions, and example data files. |

### Module Responsibilities

| Module | Responsibility |
|---|---|
| `main.py` | Application entry point, main interaction loop, API error handling, and storage error handling. |
| `ai/ai_service.py` | OpenAI API communication, AI response generation, execution limits, and incomplete response handling. |
| `ai/tool_handler.py` | Function registry, dynamic tool execution, argument structure validation, unknown tool handling, and instruction switching. |
| `ai/tools.py` | Typed AI tool definitions and reusable parameter schemas. |
| `ai/prompts.py` | AI instructions and behavior configuration. |
| `game/character.py` | Character data management, automatic inventory migration, and detailed character information. |
| `game/items.py` | Centralized item catalog loading and item lookup by ID or name. |
| `game/inventory.py` | Inventory migration, item quantities, item addition, and item removal. |
| `game/merchant.py` | Merchant catalog access, item purchasing, item selling, price calculation, and transaction validation. |
| `storage/history.py` | Conversation history management using centralized JSON storage. |
| `storage/json_storage.py` | Centralized JSON loading, atomic saving, data type validation, and file error handling. |
| `config.py` | Centralized application settings, AI model configuration, safety limits, and file paths. |
| `test_storage.py` | Local tests for centralized JSON storage functionality. |

The dynamic tool registry allows new AI tools to be added without
expanding conditional statements in the tool handler.

This separation improves code readability, maintainability,
scalability, and testability.

## Data Management

Persistent application data is stored in the `data/` directory.

| File | Responsibility |
|---|---|
| `character.example.json` | Example character data used for initial setup. |
| `character.json` | Current character profile, gold, level, and inventory. |
| `history.json` | Persistent conversation history. |
| `items.json` | Centralized catalog containing shared item definitions. |

File paths are centrally defined in `config.py` using Python's
`pathlib` module.

Paths are resolved relative to the project directory rather than
the current working directory.

### Centralized JSON Storage

All persistent JSON data is loaded and saved through
the `storage/json_storage.py` module.

The storage module provides:

- Shared JSON loading and saving functions.
- Default values for missing files.
- Top-level JSON data type validation.
- Invalid JSON detection.
- Atomic file replacement.
- Temporary file cleanup.
- File error handling.

The `load_json()` function uses a generic type variable to associate
the expected return type with the provided default value.

Character data is loaded as a dictionary, while conversation
history and the item catalog are loaded as lists.

The storage module is responsible for file operations and does not
contain character-specific or conversation-specific business logic.

### Atomic File Writing

Data is first written to a temporary file in the same directory
as the destination file.

After the temporary file has been successfully written and closed,
it replaces the original file.

This protects existing data against incomplete writes.

Temporary files are cleaned up after the operation whenever
possible.

### Storage Error Handling

The application handles the following storage-related situations:

| Situation | Application Behavior |
|---|---|
| Missing JSON file | Returns the provided default value. |
| Invalid JSON content | Raises a validation error. |
| Unexpected top-level data type | Raises a validation error. |
| File access error | Raises a file operation error. |
| Failed file replacement | Reports the error without intentionally overwriting the original data. |

Invalid or corrupted JSON files are not automatically overwritten
with default values.

When a storage error reaches the main application loop, the
application displays an error message and terminates to prevent
further operations with potentially inconsistent data.

Atomic file writing does not provide automatic backups, concurrent
write protection, or transaction rollback across multiple files.

## Centralized Item Catalog

All shared item definitions are stored in `data/items.json`.

The catalog acts as the central source of item information,
including names, prices, categories, and descriptions.

### Item Structure

Each item contains the following properties:

| Property | Responsibility |
|---|---|
| `id` | Stable, unique item identifier. |
| `name` | Item name used for identification. |
| `category` | Item category. |
| `price` | Base purchase price. |
| `description` | Description of the item. |

Example item:

```json
{
    "id": 2,
    "name": "simple bow",
    "category": "weapon",
    "price": 10,
    "description": "A simple wooden bow."
}
```

Item IDs and names should be unique within the catalog.

Existing item IDs should remain stable because character
inventories reference them.

### Item Lookup

Item catalog operations are handled by `game/items.py`.

| Function | Responsibility |
|---|---|
| `load_items()` | Loads the complete item catalog. |
| `get_item_by_id()` | Finds an item using its unique identifier. |
| `get_item_by_name()` | Finds an item using its exact name, ignoring letter case. |

Item lookup functions return `None` when the requested item
does not exist.

A missing or empty item catalog raises a validation error.

Item names, prices, categories, and descriptions are not duplicated
inside character inventories.

## Inventory Management

Inventory operations are handled by `game/inventory.py`.

The inventory uses item identifiers and quantities rather than
repeated item names.

### Inventory Structure

Example character inventory:

```json
{
    "inventory": [
        {
            "item_id": 2,
            "quantity": 3
        },
        {
            "item_id": 3,
            "quantity": 1
        }
    ]
}
```

This inventory contains three simple bows and one wooden shield.

Identical items share a single inventory entry.

The quantity property represents the number of owned copies
of an item.

### Inventory Operations

| Function | Responsibility |
|---|---|
| `migrate_inventory()` | Converts legacy inventory entries and combines identical items. |
| `get_item_quantity()` | Returns the owned quantity of an item. |
| `add_item()` | Adds an item or increases its existing quantity. |
| `remove_item()` | Removes an item or decreases its existing quantity. |

Inventory operations support positive integer quantities.

Removing the final copy of an item removes its inventory entry.

Attempting to remove more items than the player owns returns
`False` without changing the inventory.

Inventory operations modify data in memory and do not directly
handle gold or persistent file storage.

### Automatic Inventory Migration

The application supports character files created before the
centralized inventory system was introduced.

Legacy inventory example:

```json
{
    "inventory": [
        "simple bow",
        "simple bow",
        "wooden shield"
    ]
}
```

After migration:

```json
{
    "inventory": [
        {
            "item_id": 2,
            "quantity": 2
        },
        {
            "item_id": 3,
            "quantity": 1
        }
    ]
}
```

Migration is performed automatically when character data is loaded.

Legacy item names are resolved using the centralized item catalog.

Identical items are combined into quantity-based inventory entries.

Unknown legacy item names raise a validation error rather than
being silently removed.

The migration process can be repeated without increasing existing
item quantities.

Migrated data is permanently saved during the next successful
character save operation.

### Detailed Inventory Display

The `show_info()` function combines character inventory entries
with information from the centralized item catalog.

Example inventory entry returned to the AI:

```json
{
    "id": 2,
    "name": "simple bow",
    "category": "weapon",
    "price": 10,
    "description": "A simple wooden bow.",
    "quantity": 2
}
```

This allows the AI to display detailed inventory information
without duplicating item definitions in persistent character data.

An unknown item ID raises a validation error when detailed
inventory information is requested.

### Current Inventory Limitations

- Identical items share a single inventory entry.
- Individual item durability is not implemented.
- Unique properties of individual item instances are not supported.
- Equipment slots and equipment bonuses are not implemented.
- Inventory capacity limits are not implemented.
- Full item catalog schema validation is not implemented.
- Catalog ID and name uniqueness are not automatically enforced.

## Getting Started

### 1. Install Dependencies

Create and activate a Python virtual environment, then install
the required dependencies:

```bash
pip install -r requirements.txt
```

### 2. Configure the OpenAI API Key

Set the `OPENAI_API_KEY` environment variable before starting
the application.

Never commit API keys or other credentials to the repository.

### 3. Initialize Character Data

Create `data/character.json` by copying
`data/character.example.json`.

The character file contains the player's initial character
information, gold, level, and inventory.

The `data/items.json` file is included in the repository and
does not require manual initialization.

The `data/history.json` file is created automatically when
conversation history is first successfully saved.

Existing character files using the legacy inventory format
are supported through automatic inventory migration.

### 4. Run the Application

Start the application from the project directory:

```bash
python main.py
```

Enter a message to interact with the AI.

Type `quit` to exit the application.

## Merchant System

The merchant system allows players to interact with a fantasy
merchant using natural language.

Available operations include:

- Viewing available items.
- Purchasing items.
- Selling owned items.
- Viewing character information.
- Checking available gold and inventory.

The merchant uses the centralized item catalog rather than
maintaining separate hardcoded item definitions.

Item prices and transaction rules are controlled by Python
rather than generated by the AI.

### Purchasing Items

When purchasing an item, the application validates:

- Whether the item exists.
- Whether character data is available.
- Whether the player has enough gold.

After a successful purchase, one copy of the item is added
to the player's inventory and its price is deducted from
the player's gold.

If the player already owns the item, its existing quantity
is increased.

The updated character data is saved to persistent storage.

### Selling Items

Players can sell items they currently own.

The selling price is calculated as 50% of the original catalog
price, rounded down to the nearest integer.

After a successful sale, the owned quantity is reduced by one
and the selling price is added to the player's gold.

If the remaining quantity reaches zero, the inventory entry
is removed.

The updated character data is saved to persistent storage.

Each purchase or sale currently processes one item.

## AI Tool System

The application uses OpenAI Function Calling to connect
natural language interactions with Python game logic.

### Available Tools

| Tool | Responsibility |
|---|---|
| `shop_list` | Returns the centralized merchant catalog. |
| `show_character` | Returns current character information and detailed inventory quantities. |
| `buy_item` | Purchases one item using its catalog name. |
| `sell_item` | Sells one owned item using its catalog name. |

Tool definitions are stored in `ai/tools.py`.

Tool execution is managed by `ai/tool_handler.py` using
a centralized function registry.

The AI is responsible for interpreting player requests, while
Python is responsible for executing and validating game actions.

### Name-Based Item Identification

Purchase and sale tools receive the `item_name` argument instead
of requiring the AI to determine an item ID.

Example tool arguments:

```json
{
    "item_name": "simple bow"
}
```

Python resolves the provided name using the centralized item
catalog and obtains the corresponding internal item ID.

The AI is instructed to retrieve the current catalog before
executing a transaction and use an exact catalog item name.

This removes the need for the AI to manually associate item
names with numerical identifiers.

Unknown item names are rejected by the transaction functions.

The AI may still select an incorrect existing item name.
Name-based identification reduces ID selection errors but
does not guarantee correct interpretation of player requests.

## Application Configuration

Application settings are centralized in `config.py`.

| Setting | Default Value | Responsibility |
|---|---|---|
| `AI_MODEL` | `gpt-4.1-mini` | OpenAI model used by the application. |
| `MAX_HISTORY_MESSAGES` | `10` | Maximum number of recent history messages sent in the initial API request. |
| `MAX_TOOL_ROUNDS` | `5` | Maximum number of tool execution rounds per interaction. |
| `MAX_OUTPUT_TOKENS` | `500` | Maximum number of output tokens per API response. |

File paths are also managed in `config.py` using `pathlib`.

### Configured Data Paths

| Setting | Responsibility |
|---|---|
| `BASE_DIR` | Root project directory. |
| `DATA_DIR` | Persistent data directory. |
| `HISTORY_FILE` | Conversation history file. |
| `CHARACTER_FILE` | Character data file. |
| `ITEMS_FILE` | Centralized item catalog file. |

## AI Safety Limits

The application implements configurable limits to prevent
uncontrolled AI processing and excessive tool execution.

### Tool Execution Limit

The maximum number of tool execution rounds is controlled
by `MAX_TOOL_ROUNDS`.

A single round may contain multiple tool calls.

When the configured limit is reached, the application stops
further tool execution and informs the player.

Previously completed game actions remain saved.

### Output Token Limit

The maximum number of output tokens per API response is
controlled by `MAX_OUTPUT_TOKENS`.

If an AI response is incomplete because the output token limit
has been reached, the application informs the player and stops
processing that response.

### Conversation History Limit

The application stores conversation history locally but sends
only the configured number of recent history messages in the
initial API request.

This helps reduce unnecessary input token usage.

## Error Handling

The application currently handles:

- Invalid OpenAI API credentials.
- OpenAI API rate limits.
- Unknown AI tools.
- Invalid tool argument structures.
- Incomplete AI responses.
- AI tool execution limits.
- Invalid JSON files.
- Unexpected JSON data types.
- JSON file reading errors.
- JSON file writing errors.
- Missing or empty item catalogs.
- Unknown item names during inventory migration.
- Unknown item IDs during detailed inventory display.
- Invalid inventory quantities.
- Invalid inventory entry types during migration.
- Unknown transaction item names.
- Insufficient gold.
- Insufficient item quantities.
- Missing character data.

## Testing

The centralized JSON storage module includes local tests covering:

- Missing files.
- Dictionary persistence.
- List persistence.
- Invalid data types.
- Corrupted JSON files.
- Atomic write protection.
- Temporary file cleanup.

Run the storage tests using:

```bash
python test_storage.py
```

Check application syntax using:

```bash
python -m compileall ai game storage config.py main.py
```

Item catalog lookup, inventory migration, and inventory operations
can also be tested directly through their Python functions.

A comprehensive automated test suite for all game mechanics
and AI interactions is not yet implemented.

## Project Status

AI RPG Adventure is an actively developed personal learning
project.

The current implementation focuses on building a maintainable
foundation for AI-driven interactions, persistent game data,
centralized item definitions, inventory management, merchant
functionality, and future RPG mechanics.

The centralized item catalog and quantity-based inventory
provide a foundation for future equipment systems, character
statistics, consumable items, loot, and combat mechanics.

New features are gradually introduced through dedicated Git
branches and reviewed through GitHub pull requests.
