-- Create Users table
CREATE TABLE Users (
    UserID INT PRIMARY KEY AUTO_INCREMENT,
    Username VARCHAR(50) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    FullName VARCHAR(100) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    Department VARCHAR(50),
    Role VARCHAR(30) NOT NULL,
    IsActive BOOLEAN DEFAULT TRUE,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Create Suppliers table
CREATE TABLE Supplier (
    SupplierID INT PRIMARY KEY AUTO_INCREMENT,
    SupplierName VARCHAR(100) NOT NULL,
    ContactPerson VARCHAR(100),
    Email VARCHAR(100),
    Phone VARCHAR(20),
    Address VARCHAR(255),
    City VARCHAR(50),
    State VARCHAR(50),
    PostalCode VARCHAR(20),
    Country VARCHAR(50),
    PaymentTerms VARCHAR(50),
    IsActive BOOLEAN DEFAULT TRUE,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Create Items table
CREATE TABLE ItemsList (
    ItemID INT PRIMARY KEY AUTO_INCREMENT,
    ItemName VARCHAR(100) NOT NULL,
    Description TEXT,
    Category VARCHAR(50),
    UnitOfMeasure VARCHAR(20) NOT NULL,
    UnitPrice DECIMAL(10, 2) NOT NULL,
    ReorderLevel INT NOT NULL DEFAULT 10,
    CurrentStock INT NOT NULL DEFAULT 0,
    SupplierID INT,
    IsActive BOOLEAN DEFAULT TRUE,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (SupplierID) REFERENCES Supplier(SupplierID)
);

-- Create Purchase Order table
CREATE TABLE PurchaseOrder (
    POID INT PRIMARY KEY AUTO_INCREMENT,
    OrderDate DATETIME DEFAULT CURRENT_TIMESTAMP,
    ExpectedDeliveryDate DATE,
    SupplierID INT NOT NULL,
    UserID INT NOT NULL,
    Status VARCHAR(20) NOT NULL DEFAULT 'Pending', -- Pending, Approved, Delivered, Completed, Cancelled
    TotalAmount DECIMAL(12, 2) NOT NULL,
    PaymentStatus VARCHAR(20) DEFAULT 'Unpaid', -- Unpaid, Partial, Paid
    Notes TEXT,
    FOREIGN KEY (SupplierID) REFERENCES Supplier(SupplierID),
    FOREIGN KEY (UserID) REFERENCES Users(UserID)
);

-- Create Purchase Items table
CREATE TABLE PurchaseItems (
    PurchaseItemID INT PRIMARY KEY AUTO_INCREMENT,
    POID INT NOT NULL,
    ItemID INT NOT NULL,
    Quantity INT NOT NULL,
    UnitPrice DECIMAL(10, 2) NOT NULL,
    TotalPrice DECIMAL(10, 2) NOT NULL,
    Status VARCHAR(20) DEFAULT 'Pending', -- Pending, Received, Backordered, Returned
    FOREIGN KEY (POID) REFERENCES PurchaseOrder(POID),
    FOREIGN KEY (ItemID) REFERENCES ItemsList(ItemID)
);

-- Create Receiving table
CREATE TABLE Receiving (
    ReceivingID INT PRIMARY KEY AUTO_INCREMENT,
    POID INT NOT NULL,
    ReceivedDate DATETIME DEFAULT CURRENT_TIMESTAMP,
    ReceivedBy INT NOT NULL,
    InvoiceNumber VARCHAR(50),
    Notes TEXT,
    FOREIGN KEY (POID) REFERENCES PurchaseOrder(POID),
    FOREIGN KEY (ReceivedBy) REFERENCES Users(UserID)
);

-- Create Backorder table
CREATE TABLE BackOrder (
    BackOrderID INT PRIMARY KEY AUTO_INCREMENT,
    PurchaseItemID INT NOT NULL,
    QuantityBackOrdered INT NOT NULL,
    ExpectedDeliveryDate DATE,
    Status VARCHAR(20) DEFAULT 'Pending', -- Pending, Received, Cancelled
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (PurchaseItemID) REFERENCES PurchaseItems(PurchaseItemID)
);

-- Create Return List table
CREATE TABLE ReturnList (
    ReturnID INT PRIMARY KEY AUTO_INCREMENT,
    PurchaseItemID INT NOT NULL,
    ReturnDate DATETIME DEFAULT CURRENT_TIMESTAMP,
    ReturnedBy INT NOT NULL,
    QuantityReturned INT NOT NULL,
    ReasonForReturn TEXT NOT NULL,
    Status VARCHAR(20) DEFAULT 'Pending', -- Pending, Approved, Completed, Rejected
    FOREIGN KEY (PurchaseItemID) REFERENCES PurchaseItems(PurchaseItemID),
    FOREIGN KEY (ReturnedBy) REFERENCES Users(UserID)
);

-- Create Bidding table
CREATE TABLE Bidding (
    BidID INT PRIMARY KEY AUTO_INCREMENT,
    RequestDate DATETIME DEFAULT CURRENT_TIMESTAMP,
    DueDate DATE NOT NULL,
    ItemID INT NOT NULL,
    Quantity INT NOT NULL,
    SupplierID INT NOT NULL,
    UnitPrice DECIMAL(10, 2) NOT NULL,
    TotalPrice DECIMAL(12, 2) NOT NULL,
    DeliveryTimeInDays INT,
    PaymentTerms VARCHAR(50),
    BidStatus VARCHAR(20) DEFAULT 'Pending', -- Pending, Accepted, Rejected
    Notes TEXT,
    CreatedAt DATETIME DEFAULT CURRENT_TIMESTAMP,
    CreatedBy INT NOT NULL,
    FOREIGN KEY (ItemID) REFERENCES ItemsList(ItemID),
    FOREIGN KEY (SupplierID) REFERENCES Supplier(SupplierID),
    FOREIGN KEY (CreatedBy) REFERENCES Users(UserID)
);

-- Insert dummy data for Users
INSERT INTO Users (Username, Password, FullName, Email, Department, Role) VALUES
('admin', 'hashedpassword123', 'Admin User', 'admin@company.com', 'Administration', 'Administrator'),
('jsmith', 'hashedpassword456', 'John Smith', 'john.smith@company.com', 'Purchasing', 'Manager'),
('agarcia', 'hashedpassword789', 'Ana Garcia', 'ana.garcia@company.com', 'Purchasing', 'Buyer'),
('rwilson', 'hashedpassword101', 'Robert Wilson', 'robert.wilson@company.com', 'Warehouse', 'Receiver'),
('lchen', 'hashedpassword102', 'Li Chen', 'li.chen@company.com', 'Finance', 'Accountant');

-- Insert dummy data for Suppliers
INSERT INTO Supplier (SupplierName, ContactPerson, Email, Phone, Address, City, State, PostalCode, Country, PaymentTerms) VALUES
('Tech Supplies Inc.', 'Michael Brown', 'mbrown@techsupplies.com', '555-123-4567', '123 Tech Blvd', 'Silicon City', 'CA', '95123', 'USA', 'Net 30'),
('Office Solutions', 'Sarah Johnson', 'sjohnson@officesolutions.com', '555-234-5678', '456 Office Ave', 'Business Park', 'NY', '10001', 'USA', 'Net 45'),
('Global Electronics', 'David Lee', 'dlee@globalelectronics.com', '555-345-6789', '789 Circuit Dr', 'Techville', 'TX', '75001', 'USA', 'Net 15'),
('Furniture Depot', 'Jessica Williams', 'jwilliams@furnituredepot.com', '555-456-7890', '101 Chair St', 'Furnish City', 'MI', '48001', 'USA', 'Net 60'),
('Industrial Supplies Co.', 'Mark Taylor', 'mtaylor@industrialsupplies.com', '555-567-8901', '202 Factory Rd', 'Industrial Park', 'IL', '60001', 'USA', 'Net 30');

-- Insert dummy data for Items List
INSERT INTO ItemsList (ItemName, Description, Category, UnitOfMeasure, UnitPrice, ReorderLevel, CurrentStock, SupplierID) VALUES
('Laptop Computer', 'Business class laptop with 16GB RAM, 512GB SSD', 'Electronics', 'Each', 1200.00, 5, 12, 1),
('Office Desk', 'Standard 60x30 office desk with drawers', 'Furniture', 'Each', 350.00, 2, 4, 4),
('Printer Paper', 'Letter size, 8.5x11, 20lb weight', 'Office Supplies', 'Box', 45.99, 10, 22, 2),
('USB Drive 64GB', 'High-speed USB 3.0 flash drive', 'Electronics', 'Each', 18.50, 15, 30, 3),
('Ergonomic Chair', 'Adjustable office chair with lumbar support', 'Furniture', 'Each', 275.00, 3, 6, 4),
('Ballpoint Pens', 'Blue ink, medium point, box of 12', 'Office Supplies', 'Box', 8.99, 20, 35, 2),
('Monitor 27-inch', '27" 4K LED monitor', 'Electronics', 'Each', 349.99, 4, 7, 1),
('Stapler', 'Heavy duty desktop stapler', 'Office Supplies', 'Each', 22.50, 10, 15, 2),
('Power Strip', '6-outlet surge protector', 'Electronics', 'Each', 19.95, 8, 13, 3),
('Safety Gloves', 'Industrial grade protective gloves', 'Safety', 'Pair', 12.75, 25, 40, 5);

-- Insert dummy data for Purchase Orders
INSERT INTO PurchaseOrder (OrderDate, ExpectedDeliveryDate, SupplierID, UserID, Status, TotalAmount, PaymentStatus, Notes) VALUES
('2025-04-01 09:30:00', '2025-04-15', 1, 2, 'Approved', 5400.00, 'Unpaid', 'Quarterly technology purchase'),
('2025-04-02 11:15:00', '2025-04-10', 2, 3, 'Delivered', 785.75, 'Paid', 'Office supplies replenishment'),
('2025-04-05 14:20:00', '2025-04-20', 4, 2, 'Pending', 1375.00, 'Unpaid', 'New office setup for marketing department'),
('2025-04-08 10:45:00', '2025-04-18', 3, 3, 'Approved', 1257.45, 'Partial', 'Electronics for new hires'),
('2025-04-10 16:30:00', '2025-04-25', 5, 2, 'Pending', 637.50, 'Unpaid', 'Safety equipment for warehouse');

-- Insert dummy data for Purchase Items
INSERT INTO PurchaseItems (POID, ItemID, Quantity, UnitPrice, TotalPrice, Status) VALUES
(1, 1, 3, 1200.00, 3600.00, 'Received'),
(1, 7, 4, 349.99, 1399.96, 'Pending'),
(1, 4, 10, 18.50, 185.00, 'Received'),
(2, 3, 10, 45.99, 459.90, 'Received'),
(2, 6, 20, 8.99, 179.80, 'Received'),
(2, 8, 5, 22.50, 112.50, 'Backordered'),
(3, 2, 3, 350.00, 1050.00, 'Pending'),
(3, 5, 1, 275.00, 275.00, 'Pending'),
(4, 4, 15, 18.50, 277.50, 'Received'),
(4, 9, 25, 19.95, 498.75, 'Received'),
(4, 7, 1, 349.99, 349.99, 'Backordered'),
(5, 10, 50, 12.75, 637.50, 'Pending');

-- Insert dummy data for Receiving
INSERT INTO Receiving (POID, ReceivedDate, ReceivedBy, InvoiceNumber, Notes) VALUES
(1, '2025-04-12 11:20:00', 4, 'INV-TS-4512', 'Partial delivery - laptops and USB drives received'),
(2, '2025-04-11 09:45:00', 4, 'INV-OS-7834', 'Complete delivery except staplers which are backordered'),
(4, '2025-04-16 14:30:00', 4, 'INV-GE-2390', 'Partial delivery - Monitor is backordered due to stock shortage');

-- Insert dummy data for Backorder
INSERT INTO BackOrder (PurchaseItemID, QuantityBackOrdered, ExpectedDeliveryDate, Status) VALUES
(6, 5, '2025-04-25', 'Pending'),
(11, 1, '2025-04-30', 'Pending');

-- Insert dummy data for Return List
INSERT INTO ReturnList (PurchaseItemID, ReturnedBy, QuantityReturned, ReasonForReturn, Status) VALUES
(1, 3, 1, 'Laptop screen had dead pixels upon delivery', 'Approved'),
(9, 4, 3, 'Power strips arrived damaged in shipping', 'Completed');

-- Insert sample data for Bidding table
INSERT INTO Bidding (RequestDate, DueDate, ItemID, Quantity, SupplierID, UnitPrice, TotalPrice, DeliveryTimeInDays, PaymentTerms, BidStatus, Notes, CreatedBy) VALUES
('2025-04-05 09:00:00', '2025-04-12', 1, 5, 1, 1150.00, 5750.00, 7, 'Net 30', 'Accepted', 'Bid accepted due to competitive pricing and short delivery time', 3),
('2025-04-05 09:15:00', '2025-04-12', 1, 5, 3, 1200.00, 6000.00, 10, 'Net 45', 'Rejected', 'Rejected in favor of more competitive bid', 3),
('2025-04-08 13:30:00', '2025-04-15', 5, 10, 4, 265.00, 2650.00, 5, 'Net 30', 'Accepted', 'Best value among the received bids', 2),
('2025-04-08 14:00:00', '2025-04-15', 5, 10, 2, 280.00, 2800.00, 8, 'Net 30', 'Rejected', 'Higher price than competing bid', 2),
('2025-04-10 10:45:00', '2025-04-20', 10, 100, 5, 11.50, 1150.00, 3, 'Net 15', 'Pending', 'Awaiting review by purchasing manager', 3);