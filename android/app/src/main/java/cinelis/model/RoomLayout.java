package cinelis.model;

import java.util.List;

/** A room's seats and their row-major positions, including gaps for aisles. */
public final class RoomLayout {
    private final int columns;
    private final List<Seat> seats;
    private final List<Seat> cells;

    public RoomLayout(int columns, List<Seat> seats, List<Seat> cells) {
        this.columns = columns;
        this.seats = seats;
        this.cells = cells;
    }

    public int getColumns() {
        return columns;
    }

    public List<Seat> getSeats() {
        return seats;
    }

    public List<Seat> getCells() {
        return cells;
    }
}
