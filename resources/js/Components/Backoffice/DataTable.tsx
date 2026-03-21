import {
    flexRender,
    getCoreRowModel,
    getFilteredRowModel,
    getSortedRowModel,
    useReactTable,
    type Column,
    type ColumnDef,
    type RowData,
    type SortingState,
} from '@tanstack/react-table';
import { useState } from 'react';
import { FiChevronDown, FiChevronUp, FiChevronsDown, FiSearch } from 'react-icons/fi';

import EmptyState from './EmptyState';

interface SortIconProps<TData extends RowData> {
    column: Column<TData, unknown>;
}

interface DataTableProps<TData extends RowData> {
    columns: ColumnDef<TData, unknown>[];
    data: TData[];
    emptyDescription?: string;
    emptyTitle: string;
    searchPlaceholder?: string;
}

function SortIcon<TData extends RowData>({ column }: SortIconProps<TData>) {
    const direction = column.getIsSorted();

    if (direction === 'asc') {
        return <FiChevronUp aria-hidden="true" />;
    }

    if (direction === 'desc') {
        return <FiChevronDown aria-hidden="true" />;
    }

    return <FiChevronsDown aria-hidden="true" />;
}

export default function DataTable<TData extends RowData>({
    columns,
    data,
    emptyTitle,
    emptyDescription,
    searchPlaceholder = '',
}: DataTableProps<TData>) {
    const [globalFilter, setGlobalFilter] = useState('');
    const [sorting, setSorting] = useState<SortingState>([]);

    const table = useReactTable({
        columns,
        data,
        getCoreRowModel: getCoreRowModel(),
        getFilteredRowModel: getFilteredRowModel(),
        getSortedRowModel: getSortedRowModel(),
        onGlobalFilterChange: setGlobalFilter,
        onSortingChange: setSorting,
        state: {
            globalFilter,
            sorting,
        },
    });

    return (
        <div className="sabo-bo-table">
            <div className="sabo-bo-table__toolbar">
                <label className="sabo-bo-table__search">
                    <FiSearch aria-hidden="true" />
                    <input
                        type="search"
                        value={globalFilter}
                        onChange={(event) => setGlobalFilter(event.target.value)}
                        placeholder={searchPlaceholder}
                    />
                </label>
            </div>

            <div className="sabo-bo-table__viewport">
                <table>
                    <thead>
                        {table.getHeaderGroups().map((headerGroup) => (
                            <tr key={headerGroup.id}>
                                {headerGroup.headers.map((header) => (
                                    <th key={header.id}>
                                        {header.isPlaceholder ? null : header.column.getCanSort() ? (
                                            <button type="button" onClick={header.column.getToggleSortingHandler()}>
                                                <span>{flexRender(header.column.columnDef.header, header.getContext())}</span>
                                                <SortIcon column={header.column} />
                                            </button>
                                        ) : (
                                            flexRender(header.column.columnDef.header, header.getContext())
                                        )}
                                    </th>
                                ))}
                            </tr>
                        ))}
                    </thead>

                    <tbody>
                        {table.getRowModel().rows.length > 0 ? (
                            table.getRowModel().rows.map((row) => (
                                <tr key={row.id}>
                                    {row.getVisibleCells().map((cell) => (
                                        <td key={cell.id}>
                                            {flexRender(cell.column.columnDef.cell, cell.getContext())}
                                        </td>
                                    ))}
                                </tr>
                            ))
                        ) : (
                            <tr>
                                <td colSpan={Math.max(columns.length, 1)}>
                                    <EmptyState title={emptyTitle} description={emptyDescription} />
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
        </div>
    );
}
