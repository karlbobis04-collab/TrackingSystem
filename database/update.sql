
/*gs_objects*/
alter table gs_objects
add vehiclePlate_rightLetter varchar(10) null;

alter table gs_objects
add vehiclePlate_middleLetter varchar(10) null;

alter table gs_objects
add vehiclePlate_leftLetter varchar(10) null;

alter table gs_objects
add sequenceNumber varchar(50) null;

alter table gs_objects
add plateType varchar(20) null;

alter table gs_objects
add response varchar(255) null;

alter table gs_objects
add referenceKey varchar(255) null;

/*gs_user_object_drivers*/
alter table gs_user_object_drivers
add driver_dateOfBirthHijri date null;

alter table gs_user_object_drivers
add referenceKey varchar(255) null;

/*gs_users*/
alter table gs_users
add identity_number varchar(100) null;

alter table gs_users
add commercial_record_number varchar(100) null;

alter table gs_users
add commercial_record_issueDateHijri date null;

alter table gs_users
add phone_number varchar(100) null;

alter table gs_users
add extension_number varchar(100) null;

alter table gs_users
add manager_name varchar(255) null;

alter table gs_users
add manager_phone_number varchar(100) null;

alter table gs_users
add manager_mobile_number varchar(255) null;

alter table gs_users
add response varchar(100) null;

alter table gs_users
add referenceKey varchar(255) null;
