<?php

// Child Class

class PDFNotes extends Product 
{
    private string $pdfFolder = 'pdf notes/';

    // All available PDF notes from pdf notes folder
    private array $notes = [
        // IT Category
        [
            'id' => 'pdf001',
            'title' => 'Database Concepts & SQL, DDL Notes',
            'category' => 'IT',
            'description' => 'Comprehensive notes on database concepts and SQL DDL statements',
            'price' => 35,
            'author' => 'Mariane Sanchez',
            'thumbnail' => 'images/notes/IM_Database.jpg',
            'filename' => 'IT/Database Concepts & SQL DDL Notes.pdf',
            'available' => true
        ],
        [
            'id' => 'pdf002',
            'title' => 'DSA Fundamentals ADT, Stacks, and Queues',
            'category' => 'IT',
            'description' => 'Fundamental concepts of Data Structures including ADT, Stacks, and Queues',
            'price' => 45,
            'author' => 'Khyle Recaña',
            'thumbnail' => 'images/notes/DSA_Fundamentals.jpg',
            'filename' => 'IT/DSA Fundamentals ADT, Stacks, and Queues.pdf',
            'available' => true
        ],
        [
            'id' => 'pdf003',
            'title' => 'Ethernet Cables and RJ45 Wiring Guide',
            'category' => 'IT',
            'description' => 'Complete guide to Ethernet cables and RJ45 wiring standards',
            'price' => 45,
            'author' => 'Mariane Sanchez',
            'thumbnail' => 'images/notes/DC_Ethernet.jpg',
            'filename' => 'IT/Ethernet Cables and RJ45 Wiring Guide.pdf',
            'available' => true
        ],
        [
            'id' => 'pdf004',
            'title' => 'Introduction to Operating System',
            'category' => 'IT',
            'description' => 'Introductory guide to operating systems concepts and architecture',
            'price' => 40,
            'author' => 'Khyle Recaña',
            'thumbnail' => 'images/notes/Intro to OS.jpg',
            'filename' => 'IT/Introduction to Operating System.pdf',
            'available' => true
        ],
        [
            'id' => 'pdf005',
            'title' => 'Networking Fundamentals & Subnetting',
            'category' => 'IT',
            'description' => 'Essential networking fundamentals and subnetting review material',
            'price' => 35,
            'author' => 'Khyle Recaña',
            'thumbnail' => 'images/notes/Network.jpg',
            'filename' => 'IT/Networking Fundamentals & Subnetting Reviewer.pdf',
            'available' => true
        ],
        [
            'id' => 'pdf006',
            'title' => 'Operating System Structure',
            'category' => 'IT',
            'description' => 'Deep dive into operating system structure and components',
            'price' => 40,
            'author' => 'Khyle Recaña',
            'thumbnail' => 'images/notes/OS_Structure.jpg',
            'filename' => 'IT/Operating System Structure.pdf',
            'available' => true
        ],
        // BUSINESS Category
        [
            'id' => 'pdf007',
            'title' => 'Introduction to E-Commerce & Payment Gateways',
            'category' => 'BUSINESS',
            'description' => 'Introduction to e-commerce platforms and payment gateway integration',
            'price' => 55,
            'author' => 'Khyle Recaña, Mariane Sanchez',
            'thumbnail' => 'images/notes/Ecommerce.jpg',
            'filename' => 'BUSINESS/Introduction to E-Commerce & Payment Gateways.pdf',
            'available' => true
        ],
        // SCIENCE Category
        [
            'id' => 'pdf008',
            'title' => 'Biotic Factors & Air Pollution',
            'category' => 'SCIENCE',
            'description' => 'Study material on biotic factors and air pollution effects',
            'price' => 35,
            'author' => 'Khyle Recaña',
            'thumbnail' => 'images/notes/Biotic Factors.jpg',
            'filename' => 'SCIENCE/Biotic Factors & Air Pollution.pdf',
            'available' => true
        ],
        [
            'id' => 'pdf009',
            'title' => 'Environmental Stability',
            'category' => 'SCIENCE',
            'description' => 'Comprehensive notes on environmental stability and conservation',
            'price' => 35,
            'author' => 'Mariane Sanchez',
            'thumbnail' => 'images/notes/Environmental Stability.jpg',
            'filename' => 'SCIENCE/Environmental Stability.pdf',
            'available' => true
        ],
        // ARTS Category
        [
            'id' => 'pdf010',
            'title' => 'HCI: Design Principles Hue, Saturation, and Value',
            'category' => 'ARTS',
            'description' => 'Design principles for human-computer interaction with color theory',
            'price' => 30,
            'author' => 'Mara Tolentino',
            'thumbnail' => 'images/notes/HCI_Design.jpg',
            'filename' => 'ARTS/HCI Design Principles Hue, Saturation, and Value.pdf',
            'available' => true
        ],
        [
            'id' => 'pdf011',
            'title' => 'Reading Visual Arts Nomadic & Folk Art History',
            'category' => 'ARTS',
            'description' => 'History and analysis of nomadic and folk art traditions',
            'price' => 45,
            'author' => 'Khyle Recaña',
            'thumbnail' => 'images/notes/RVA_Visual Arts.jpg',
            'filename' => 'ARTS/Reading Visual Arts Nomadic & Folk Art History.pdf',
            'available' => true
        ],
        // OTHERS Category
        [
            'id' => 'pdf012',
            'title' => 'First Mass & History of Taxation',
            'category' => 'OTHERS',
            'description' => 'Historical documentation on the First Mass and taxation systems',
            'price' => 55,
            'author' => 'Khyle Recaña',
            'thumbnail' => 'images/notes/RIPH_History.jpg',
            'filename' => 'OTHERS/First Mass & History of Taxation.pdf',
            'available' => true
        ],
        [
            'id' => 'pdf013',
            'title' => 'SDGs and Electoral Reform',
            'category' => 'OTHERS',
            'description' => 'Study material on Sustainable Development Goals and electoral reform',
            'price' => 35,
            'author' => 'Khyle Recaña',
            'thumbnail' => 'images/notes/PolGov_SDGs.jpg',
            'filename' => 'OTHERS/SDGs and Electoral Reform.pdf',
            'available' => true
        ]
    ];

    // Add to PDFNotes class
    public function searchNotesByExactTitle(string $keyword) // Search notes by exact title match
    {
        $results = [];
        foreach ($this->notes as $note) {
            if (strcasecmp($note['title'], $keyword) === 0) { 
                $results[] = $note;
            }
        }
        return $results;
    }

    public function searchNotesByAuthor(string $author) // Search notes by exact author name
    {
        $results = [];
        foreach ($this->notes as $note) {
            if (strcasecmp($note['author'], $author) === 0) {
                $results[] = $note;
            }
        }
        return $results;
    }

    public function searchNotesByCategory(string $keyword) // Search notes by exact category match
    {
        $results = [];
        foreach ($this->notes as $note) {
            if (strcasecmp($note['category'], $keyword) === 0) {
                $results[] = $note;
            }
        }
        return $results;
    }

    // Constructor to initialize PDF note properties
    public function __construct( 
        private string $id,
        private string $title,
        private float $price,
        private bool $available = true
    ) {
        if ($price < 0) {
            $price = 0;
        }

        if (empty($title)) {
            $title = "Untitled PDF";
        }
    }

    // __set function used for property access and validation
    public function __set(string $name, mixed $value): void
    {
        if ($name == "price" && $value < 0) {
            echo "<p>Invalid price set</p>\n";
            $this->price = 0;
        } elseif ($name == "available" && !is_bool($value)) {
            echo "<p>Invalid availability value</p>\n";
        } else {
            $this->$name = $value;
        }
    }

    // __get function used for property access
    public function __get(string $name): mixed
    {
        return $this->$name;
    }

    // __clone method to reset price and availability when cloning a note
    public function __clone()
    {
        $this->price = 0;
        $this->available = false;
    }

    // __toString method to display note information in a formatted way
    public function __toString()
    {
        $output = "<div class='pdf-note'>\n";
        $output .= "<p><strong>Title:</strong> " . htmlspecialchars($this->title) . "<br>\n";
        $output .= "<strong>Price:</strong> ₱" . number_format($this->price, 2) . "<br>\n";
        $output .= "<strong>Availability:</strong> ";
        $output .= $this->available ? "In Stock</p>\n" : "Out of Stock</p>\n";
        $output .= "</div>\n";
        return $output;
    }

    // Get all available PDF notes
    public function getAllNotes()
    {
        return $this->notes;
    }

    // Get a specific note by ID
    public function getNoteById(string $id)
    {
        foreach ($this->notes as $note) {
            if ($note['id'] === $id) {
                return $note;
            }
        }
        return null;
    }

    // Get notes by category
    public function getNotesByCategory(string $category)
    {
        return array_filter($this->notes, function ($note) use ($category) {
            return $note['category'] === $category;
        });
    }

    // Get available notes only
    public function getAvailableNotes()
    {
        return array_filter($this->notes, function ($note) {
            return $note['available'] === true;
        });
    }

    // Purchase a note (reduce inventory if applicable)
    public function purchaseNote(string $id)
    {
        $note = $this->getNoteById($id);

        if ($note && $note['available']) {
            return [
                'success' => true,
                'message' => 'Note purchased successfully',
                'note' => $note
            ];
        }

        return [
            'success' => false,
            'message' => 'Note not available for purchase'
        ];
    }

    // Mark note as unavailable
    public function markUnavailable()
    {
        $this->available = false;
    }

    // Mark note as available
    public function markAvailable()
    {
        $this->available = true;
    }

    // Get note download path
    public function getDownloadPath(string $filename)
    {
        $filepath = $this->pdfFolder . $filename;

        if (file_exists($filepath)) {
            return $filepath;
        }

        return null;
    }

    // Get all categories
    public function getCategories()
    {
        $categories = [];
        foreach ($this->notes as $note) {
            if (!in_array($note['category'], $categories)) {
                $categories[] = $note['category'];
            }
        }
        return $categories;
    }

    // Search notes by keyword
    public function searchNotes(string $keyword)
    {
        $keyword = strtolower($keyword);
        return array_filter($this->notes, function ($note) use ($keyword) {
            return stripos($note['title'], $keyword) !== false ||
                stripos($note['description'], $keyword) !== false;
        });
    }

    // Get average price
    public function getAveragePrice()
    {
        if (empty($this->notes)) {
            return 0;
        }

        $total = array_sum(array_column($this->notes, 'price'));
        return $total / count($this->notes);
    }

    // Get total inventory value
    public function getTotalValue()
    {
        return array_sum(array_column($this->notes, 'price'));
    }

    // Display note information
    public function displayNote()
    {
        return $this->__toString();
    }

    // Get note count by category
    public function getNoteCountByCategory(string $category)
    {
        return count($this->getNotesByCategory($category));
    }

    // Get highest priced note
    public function getHighestPricedNote()
    {
        if (empty($this->notes)) {
            return null;
        }
        return max($this->notes, fn($a, $b) => $a['price'] <=> $b['price']);
    }

    // Get lowest priced note
    public function getLowestPricedNote()
    {
        if (empty($this->notes)) {
            return null;
        }
        return min($this->notes, fn($a, $b) => $a['price'] <=> $b['price']);
    }
}
